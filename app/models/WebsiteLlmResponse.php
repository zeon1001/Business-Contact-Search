<?php
/** Keep reasoning out of summaries and explain generation failures without logging raw replies. */
class WebsiteLlmResponse {
    public static function parse($response,$code){
        $envelope=json_decode($response,true);
        $choice=is_array($envelope)?($envelope['choices'][0]??[]):[];
        if(!is_array($choice))$choice=[];
        $message=is_array($choice)?($choice['message']??[]):[];
        if(!is_array($message))$message=[];
        $content=$message['content']??null;
        $reasoning=$message['reasoning_content']??$message['reasoning']??null;
        $finish=$choice['finish_reason']??null;
        $diagnostics=[
            'finish_reason'=>in_array($finish,['stop','length','tool_calls','content_filter','function_call'],true)?$finish:($finish===null?'not_provided':'other'),
            'content_chars'=>is_string($content)?mb_strlen($content):0,
            'reasoning_chars'=>is_string($reasoning)?mb_strlen($reasoning):0,
        ];
        foreach(['completion_tokens'=>$envelope['usage']['completion_tokens']??null,'reasoning_tokens'=>$envelope['usage']['completion_tokens_details']['reasoning_tokens']??null] as $key=>$value){
            if(is_int($value)&&$value>=0)$diagnostics[$key]=$value;
        }
        $fail=function($reason)use($code,&$diagnostics){
            $details=[];foreach($diagnostics as $key=>$value)$details[]=$key.'='.$value;
            return ['ok'=>false,'error'=>$reason.' ('.implode('; ',$details).')','code'=>$code,'diagnostics'=>$diagnostics];
        };
        if($code<200||$code>=300)return $fail('LLM returned HTTP '.(int)$code.'. Check the provider/server logs for the rejected request or server error.');
        if(!is_array($envelope))return $fail('LLM server returned a response that is not valid JSON.');
        if(isset($envelope['error']))return $fail('LLM server returned an API error instead of a chat completion.');
        if($finish==='length')return $fail('LLM reached the output token limit before completing its final answer. Check whether thinking is enabled before increasing Max Tokens.');
        if($finish==='content_filter')return $fail('LLM server filtered the response.');
        if($finish==='tool_calls'||$finish==='function_call')return $fail('LLM returned a tool call instead of the requested company JSON.');
        if(!is_string($content)||trim($content)==='')return $fail($diagnostics['reasoning_chars']>0?'LLM returned reasoning only, with no final answer. Check the non-thinking setting and vLLM reasoning parser.':'LLM returned no final summary content.');
        $clean=trim($content);
        // Some servers leave completed reasoning blocks in content rather than separating them.
        // Only parse the final answer after an explicit closing boundary, never JSON inside reasoning.
        if(substr($clean,0,1)!=='{'&&stripos($clean,'</think>')!==false){
            $end=strripos($clean,'</think>');$diagnostics['reasoning_chars']=max($diagnostics['reasoning_chars'],mb_strlen(substr($clean,0,$end)));
            $clean=trim(substr($clean,$end+strlen('</think>')));
        }
        if(preg_match('/^<think\b/i',$clean)||preg_match('/^(?:Thinking Process|Analysis)\s*:/i',$clean))return $fail('LLM returned reasoning text instead of a final JSON answer. Check that thinking is disabled.');
        if($clean==='')return $fail('LLM completed its reasoning but returned no final JSON answer.');
        if(preg_match('/^```(?:json)?\s*(.*?)\s*```$/is',$clean,$match))$clean=$match[1];
        $clean=preg_replace('/^\s*json\s*/i','',$clean);
        $parsed=json_decode($clean,true);
        if(json_last_error()!==JSON_ERROR_NONE){
            // Preserve valid JSON's typographic quotation marks inside description strings.
            $repaired=str_replace(["\xE2\x80\x9C","\xE2\x80\x9D","\xE2\x80\x98","\xE2\x80\x99"],['"','"',"'","'"],$clean);
            $repaired=preg_replace('/,\s*([}\]])/m','$1',$repaired);$parsed=json_decode($repaired,true);
        }
        if(json_last_error()!==JSON_ERROR_NONE)return $fail('LLM final answer is not valid JSON: '.json_last_error_msg().'.');
        if(!is_array($parsed)||!is_string($parsed['summary']??null)||in_array(trim($parsed['summary']),['','N/A'],true))return $fail('LLM JSON is missing a non-empty summary string.');
        if(preg_match('/^\s*(?:Thinking Process\s*:|<think\b)/i',$parsed['summary']))return $fail('LLM placed reasoning text in the summary field instead of a company description.');
        return ['ok'=>true,'summary'=>trim($parsed['summary']),'logo'=>is_string($parsed['logo_url']??null)?$parsed['logo_url']:null,'code'=>$code,'diagnostics'=>$diagnostics];
    }
}
