// Requires a hidden Chrome with --remote-debugging-port=18794 and the CLI-rendered fixtures.
// node tests/browser-managed-layout.cjs <fixture-directory>
const fs = require('fs'), path = require('path'), {pathToFileURL} = require('url'), assert = require('assert/strict');
const root = process.argv[2];
const delay = ms => new Promise(resolve => setTimeout(resolve,ms));
let closeBrowser = async () => {};
(async()=>{
    let tabs;
    for(let i=0;i<50;i++){try{tabs=await(await fetch('http://127.0.0.1:18794/json/list')).json();break;}catch(error){await delay(100);}}
    if(!tabs)throw Error('Browser did not expose its local debugging endpoint');
    const socket=new WebSocket(tabs.find(tab=>tab.type==='page').webSocketDebuggerUrl);
    await new Promise((resolve,reject)=>{socket.addEventListener('open',resolve,{once:true});socket.addEventListener('error',reject,{once:true});});
    let id=0;const requests=new Map();socket.addEventListener('message',event=>{const data=JSON.parse(event.data);const pending=requests.get(data.id);if(pending){requests.delete(data.id);data.error?pending.reject(Error(data.error.message)):pending.resolve(data.result);}});
    const command=(method,params={})=>new Promise((resolve,reject)=>{const next=++id;requests.set(next,{resolve,reject});socket.send(JSON.stringify({id:next,method,params}));});
    closeBrowser=async()=>{try{await command('Browser.close');}catch(error){}socket.close();};
    await command('Page.enable');
    for(const mode of ['rescan','add'])for(const [width,height,mobile]of[[1440,900,false],[900,1400,false],[390,844,true],[320,740,true],[844,390,true]]){
        await command('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile});
        await command('Page.navigate',{url:pathToFileURL(path.join(root,mode+'.html')).href});
        let report;
        for(let attempt=0;attempt<80;attempt++){
            const result=await command('Runtime.evaluate',{expression:'document.getElementById("qa-report")?.textContent',returnByValue:true});
            if(result.result.value){const candidate=JSON.parse(result.result.value);if(candidate.width===width&&candidate.mode===mode){report=candidate;break;}}
            await delay(50);
        }
        assert(report,'Page did not finish at '+mode+' '+width);
        assert(!report.pageOverflow&&report.dialogInside&&report.closeVisible,'Page/dialog overflow at '+mode+' '+width);
        assert(report.managedWidth>=110&&report.radioWidth===16&&report.columns===4&&report.stickyManaged==='sticky','Unreadable comparison at '+mode+' '+width);
        assert(report.actionBlocked&&report.errors.length===0,'Missing ambiguity guard or JavaScript error at '+mode+' '+width);
        const shot=await command('Page.captureScreenshot',{format:'png',captureBeyondViewport:false,fromSurface:true});fs.writeFileSync(path.join(root,mode+'-verified-'+width+'x'+height+'.png'),Buffer.from(shot.data,'base64'));
        console.log(JSON.stringify(report));
    }
    await closeBrowser();console.log('PASS: actual desktop, portrait, 390/320px mobile and mobile-landscape layouts in both add and rescan dialogs.');
})().catch(async error=>{console.error(error);await closeBrowser();process.exitCode=1;});
