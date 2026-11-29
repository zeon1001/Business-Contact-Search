<?php
/** Store only a restricted Quill Delta, never executable HTML or embeds. */
class ManagedBusinessNoteDocument {
    public static function validate($input, $allowEmpty = false) {
        if (!is_array($input) || array_keys($input) !== ['ops'] || !is_array($input['ops']) || array_values($input['ops']) !== $input['ops'] || count($input['ops']) > 10000) throw new InvalidArgumentException('Invalid note document.');
        $ops = []; $text = '';
        foreach ($input['ops'] as $op) {
            if (!is_array($op) || !isset($op['insert']) || !is_string($op['insert']) || array_diff(array_keys($op), ['insert','attributes'])) throw new InvalidArgumentException('Notes support text and basic formatting only.');
            $clean = ['insert'=>$op['insert']]; $attributes = $op['attributes'] ?? [];
            if (!is_array($attributes)) throw new InvalidArgumentException('Invalid note formatting.');
            foreach ($attributes as $key=>$value) {
                if (in_array($key,['bold','italic','underline','strike'],true) && is_bool($value)) $clean['attributes'][$key]=$value;
                elseif ($key === 'list' && in_array($value,['bullet','ordered'],true)) $clean['attributes'][$key]=$value;
                else throw new InvalidArgumentException('Unsupported note formatting.');
            }
            $text .= $op['insert']; $ops[] = $clean;
        }
        if (mb_strlen($text) > 50000) throw new InvalidArgumentException('Notes must be 50,000 characters or shorter.');
        if (!$allowEmpty && !trim($text)) throw new InvalidArgumentException('Write a note or add an attachment before saving.');
        $json = json_encode(['ops'=>$ops], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        if (strlen($json) > 262144) throw new InvalidArgumentException('The formatted note is too large.');
        return ['content_delta'=>$json,'plain_text'=>trim($text)];
    }
}
