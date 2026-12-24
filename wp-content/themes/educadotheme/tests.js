(() => {
'use strict';
const root = document.querySelector('.ed-tests');
if (!root) return;
const data = JSON.parse(document.querySelector('[data-test-config]').textContent);
const $ = s=>root.querySelector(s);
const lang=data.info;
const LANGS=data.languages;
root.lang=data.locale;
const label=(key,values={})=>esc(data.labels[key]).replace(/\{(\w+)\}/g,(m,k)=>values[k]??m);
const TESTS=lang ? {[lang.slug]:data.questions} : {};
const scaleName=()=>esc(lang.scale_name);
const LV=code=>esc(data.blocks.find(b=>b.lv===code)?.level??code);
const esc=s=>String(s).replace(/[<>&"']/g,c=>({'"':'&quot;',"'":'&#39;','<':'&lt;','>':'&gt;','&':'&amp;'}[c]));
let kadoUid=0;
const kadoMeasure=(()=>{let c;return(t,fs)=>{c=c||document.createElement('canvas').getContext('2d');c.font=`700 ${fs}px Roboto,Arial,sans-serif`;return c.measureText(t).width}})();
function kado({pose='stand',mood='smile',size=100,outfit='',say=''}={}){
  const K='#161616',LI='#d3d360',OL='#8f8f2d',PIT='#d8b79f',W='#fff',f=n=>Math.round(n*10)/10;
  const head=size<50;
  /* view box: x0 y0 x1 y1 in the site's 240 frame */
  let bx=head?[70,6,180,108]:[28,8,224,244];
  if(!head&&pose==='point')bx[2]=(outfit==='detective'||outfit==='ninja')?252:236;
  if(outfit==='wizard')bx[1]=head?-30:-30;
  if(outfit==='hero'&&!head)bx[1]=Math.min(bx[1],0);
  if(outfit&&head){bx=[62,bx[1]<6?bx[1]:-4,186,110]}
  if(outfit&&!head)bx=[14,outfit==='wizard'?-30:0,252,244];
  /* line weight: never thinner than ~1px on screen */
  const scale=size/(bx[2]-bx[0]),lite=scale<.36,SW=Math.max(2.05,.92/scale);
  const ln=(d,w=SW,c=K)=>`<path d="${d}" fill="none" stroke="${c}" stroke-width="${f(w)}" stroke-linecap="round" stroke-linejoin="round"/>`;
  /* thin limb like on the site: black outline, white core; one solid line when small */
  const tube=(d,w=2.4)=>lite?ln(d,SW*1.5):`<path d="${d}" fill="none" stroke="${K}" stroke-width="${f(w+SW*2)}" stroke-linecap="round" stroke-linejoin="round"/><path d="${d}" fill="none" stroke="${W}" stroke-width="${w}" stroke-linecap="round" stroke-linejoin="round"/>`;
  const OUT='M124 38.7C144 38.7 156 45 161 57C164 64.5 166 73 167.6 81C169 88 170 94 172.4 99.5C175.5 106.5 180.5 113 185 120.5C190.5 129.5 195.5 140 195.5 153C195.5 189 162 210.7 124 210.7C86 210.7 52.5 189 52.5 153C52.5 140 57.5 129.5 63 120.5C67.5 113 72.5 106.5 75.6 99.5C78 94 79 88 80.4 81C82 73 84 64.5 87 57C92 45 104 38.7 124 38.7Z';
      const sw=`stroke="${K}" stroke-width="${f(SW)}" stroke-linejoin="round"`;
  /* glasses: one frame with winged temples, soft U-shaped lenses, short bridge */
  const HALF='M119.3 68.9C116.5 65.6 112 65.2 105 65C99 64.9 94 66.6 91 67.8C86 69.6 82 72.3 79.7 75.1C78.9 76.6 80.2 77.3 81.4 76.9C84.5 76.1 86.8 74.4 90.2 72.4C88.8 74.4 88.8 78 89.2 82C89.9 90 94 93.1 103 93.7C112 94.2 118.7 91 120 84C120.7 80 120.5 76 121.4 73.2';
  const LENS='M100 70.6C94.6 71.2 92.2 72.6 92.3 78C92.5 87 95 89.9 104 90.3C113 90.6 117 88.5 117.7 81C118 75 118 71.5 113.5 70.6C109 70 104 70.1 100 70.6Z';
  const mir=x=>x+`<g transform="matrix(-1 0 0 1 249 0)">${x}</g>`;
  const glasses=mir(ln(HALF)+(lite?'':ln(LENS)))+ln('M119.3 68.9Q124.5 67.4 129.7 68.9')+(lite?'':ln('M121.4 73.2Q124.5 71.6 127.6 73.2'));
  const th=mood==='think',dx=th?1.6:0,dy=th?-1.8:0,patch=false;
  const eyes=`<ellipse cx="${106.8+dx}" cy="${79.4+dy}" rx="4.3" ry="5.7" fill="${K}"/>`+(patch?'':`<ellipse cx="${140.2+dx}" cy="${79.4+dy}" rx="4.3" ry="5.7" fill="${K}"/>`);
  const mouth=(mood==='happy'||mood==='cheer')
    ?`<path d="M118.6 95.6C120 102 129 102 130.4 95.6Z" fill="${K}" stroke="${K}" stroke-width="1.4" stroke-linejoin="round"/>`
    :th?ln('M119.8 97.6C122 96.4 127 96.4 129.2 97.6'):ln('M118.8 95C121 99.2 128 99.2 130.2 95');
  /* hats */
  const BRIM='M97 36.6C91 36.8 81 39 80.9 44.6C80.9 49.6 93 53 105 55.3C120 58.4 137 60.4 152.5 60.3C165 60.2 178.2 58.6 178 50.4C177.8 44.4 170.5 40.4 163.6 38.4';
  const CROWN='M95.5 44.4C96.6 40.6 97.4 37.8 98.6 34.8C101 28.4 103.4 21.4 109 19C116 16.2 126 16 135.3 16C141 16 146 16.2 149.6 18C156.6 21.4 161 30 162.9 35.9C164.2 40 164.6 43 163.9 45.4C162.8 49.4 158 51.6 146 52.6C132 53.6 110 49.4 98.6 45.8C97 45.3 95.9 45 95.5 44.4Z';
  /* like on the site: the crown and brim are outlines, the head shows through the brim; white only behind the head */
  const HATFILL=`<path d="${BRIM}Z" fill="${W}"/><path d="${CROWN}" fill="${W}"/>`;
  const PANAMA=ln(BRIM)+ln(CROWN)+(lite?'':ln('M99 35.2C110 39.4 120 41.4 131 41.5C142 41.5 153 39 162.6 35.8'));
  /* hands (from the site): fist and open palm */
  const FIST='M47.4 132.9C46 131.4 44.6 131.6 43.7 133C42.2 131.6 39.4 132 39.3 134.6C39.3 136.4 39.6 137.6 39.9 138.6C40.4 140.6 42 141 43.6 140.2C44.6 141.8 46.6 142 47.8 141C49.4 142 51 141.4 51.6 139.4C52.2 137.4 52.6 135.4 52.2 133.8C51.9 132.8 51.4 132.2 50.8 131.8';
  const PALM='M186.8 106.5C184 105.6 182.4 103 182.5 100C182.6 98 183.4 96.8 183 95.2C182.6 94 181.4 93.6 181.7 92.4C182 91.2 183.6 91.2 185 92.2C186.8 93.6 186.3 96 187 97.7C187.9 97.6 187.7 96 187.6 94.4L187.7 90C187.8 88 190.8 88 190.8 90L190.3 96.2L191.9 90.9C192.4 88.8 195.2 89 194.9 91L192.9 97.6L195.6 92C196.4 90.4 198.4 91 197.8 92.8L195.2 98.8C195.6 102 194 105.2 190.4 106.3';
  const hand=(d,x,y,a,flip,a0,x0,y0,extra='')=>`<g transform="translate(${f(x)} ${f(y)}) rotate(${f(a)})${flip?' scale(1 -1)':''} rotate(${-a0}) translate(${-x0} ${-y0})"><path d="${d}" fill="${W}" ${sw} stroke-linecap="round"/>${extra}</g>`;
  const fist=(x,y,a,right)=>hand(FIST,x,y,a,right,127,49.3,131.6,lite?'':ln('M43.7 133L44 135.2M43.6 140.2L43.9 138.2M47.8 141L47.5 138.4'));
  const open=(x,y,a,right)=>hand(PALM,x,y,a,!right,-97,188.6,106.3);
  /* leg and puffy sneaker are one outline, like on the site */
  const LEG='M103.4 204L102.9 221C101.8 218.6 99.6 217.8 97.8 218.6C95.4 219.6 96 222.8 95 225.2C90 225.4 85.4 228.4 84.9 233C84.6 236 85.8 237 88.6 237.2C94 237.6 98 236.6 101.4 236.4C104.4 236.8 107.4 236.8 109.2 236.2C111 235.4 110.9 233 110.8 231C110.7 228 110 225.4 108.2 224.4C107.3 224 106.4 224.3 105.6 224.9L106.9 204';
  /* poses: [shoulder, control, wrist, hand angle, hand type, arm drawn over the body?] */
  const LD=[[63.9,122.7],[54,121],[49.3,131.6],127,'fist'],RD=[[184.1,122.7],[194,121],[198.7,131.6],53,'fist'];
  const LU=[[62,126.4],[53.6,123],[59.2,106.3],-83,'open'],RU=[[186,126.4],[194.4,123],[188.8,106.3],-97,'open'];
  const P={
    stand:{L:LD,R:RD},
    wave:{L:LD,R:RU},
    cheer:{L:LU,R:RU,jump:1},
    think:{L:LD,R:[[185,124],[196,112],[161,108],200,'fist',1]},
    point:{L:LD,R:[[185,124],[198,122],[209,113],-35,'open']}
  }[pose]||{L:LD,R:RD};
  let armsFront='',handsSvg='';const tips=[];
  [P.L,P.R].forEach(([s,c,w,a,t,over],j)=>{
    const arm=tube(`M${s[0]} ${s[1]}Q${c[0]} ${c[1]} ${w[0]} ${w[1]}`);
    const g=j&&pose==='wave'?`<g class="arm-r" style="transform-origin:${s[0]}px ${s[1]}px">${arm}${open(w[0],w[1],a,1)}</g>`:'';
    if(g){armsFront+=g}else{armsFront+=arm;handsSvg+=(t==='open'?open:fist)(w[0],w[1],a,j)}
    tips.push([w[0]+Math.cos(a*Math.PI/180)*8,w[1]+Math.sin(a*Math.PI/180)*8]);
  });
  const ly=P.jump?-6:0;
  const legs=`<g transform="translate(0 ${ly})"><g transform="translate(0 ${-ly?4:0})"><path d="${LEG}" fill="${W}" ${sw} stroke-linecap="round"/><path transform="matrix(-1 0 0 1 248 0)" d="${LEG}" fill="${W}" ${sw} stroke-linecap="round"/></g></g>`;
  /* costumes for the result personas */
  const [hx,hy]=tips[1];
  const cape=c=>`<path d="M96 66C70 120 48 170 40 222C80 232 168 232 208 222C200 170 178 120 152 66Z" fill="${c}" ${sw}/>`;
  const O={
    hero:{back:cape('#d1495b'),hand:`<g transform="rotate(12 ${f(hx)} ${f(hy)})"><path d="M${f(hx-3)} ${f(hy-4)}V${f(hy-58)}L${f(hx)} ${f(hy-66)}L${f(hx+3)} ${f(hy-58)}V${f(hy-4)}Z" fill="#dfe5ea" ${sw}/><path d="M${f(hx-11)} ${f(hy-4)}H${f(hx+11)}" stroke="${K}" stroke-width="${f(SW*2.2)}" stroke-linecap="round"/></g>`},
    super:{back:cape('#d1495b'),hat:'',mask:`<path d="M78 70C96 58 150 58 170 70L168 94C150 100 98 100 80 94Z" fill="#2b59c3" ${sw}/>${mir(`<path d="${LENS}" fill="${W}"/>`)}`,
      belly:`<path d="M128 132L111 156H122L116 174L136 148H125L131 132Z" fill="#ffd23f" ${sw}/>`},
    pilot:{hat:`<g ${sw}><path d="M86 56C84 30 102 14 124 14C146 14 164 30 162 56L166 76C166.6 82 158.6 83.4 157 78L154 60C140 54 108 54 94 60L91 78C89.4 83.4 81.4 82 82 76Z" fill="#8a5a36"/><path d="M96 34C114 28 134 28 152 34" fill="none" stroke="#5e3b22" stroke-width="${f(SW*2.6)}"/><circle cx="110" cy="33" r="9.5" fill="#bfe3ef"/><circle cx="138" cy="33" r="9.5" fill="#bfe3ef"/><path d="M105 29.5C107 27.6 110 27 112.4 27.6M133 29.5C135 27.6 138 27 140.4 27.6" fill="none" stroke="#fff" stroke-width="${f(SW*.9)}" stroke-linecap="round"/></g>`},
    detective:{hat:`<g ${sw}><path d="M72 50C78 42 170 42 176 50C178 57 152 60 124 60C96 60 70 57 72 50Z" fill="#5a4230"/><path d="M92 50C91 34 96 20 106 16C112 21 136 21 142 16C152 20 157 34 156 50C142 54 106 54 92 50Z" fill="#6b4f3a"/><path d="M92.4 43C108 47 140 47 155.6 43L156 50C142 54 106 54 92 50Z" fill="#222"/><path d="M114 19C118 26 130 26 134 19" fill="none" stroke="#4a3526"/></g>`,
      hand:`<path d="M${f(hx+2)} ${f(hy-2)}L${f(hx+10)} ${f(hy-12)}" stroke="${K}" stroke-width="${f(SW*2.4)}" stroke-linecap="round"/><circle cx="${f(hx+18)}" cy="${f(hy-22)}" r="12" fill="rgba(255,255,255,.55)" stroke="${K}" stroke-width="${f(SW*1.6)}"/>`},
    ninja:{hat:`<g ${sw}><path d="M84 56C104 46 144 46 164 56L163 64C144 56 104 56 85 64Z" fill="${K}"/><path d="M86 58C72 50 60 50 52 56M86 61C74 64 64 72 60 82" fill="none" stroke="${K}" stroke-width="${f(SW*2.2)}" stroke-linecap="round"/></g>`,
      lower:`<clipPath id="kn${++kadoUid}"><path d="${OUT}"/></clipPath><path d="M40 95C80 100 168 100 210 95V112C168 118 80 118 40 112Z" fill="#2a2a2a" clip-path="url(#kn${kadoUid})"/>`,
      hand:`<path transform="translate(${f(hx+12)} ${f(hy-6)})" d="M0 -11L3 -3L11 0L3 3L0 11L-3 3L-11 0L-3 -3Z" fill="#9aa4ad" ${sw}/>`},
    wizard:{hat:`<g ${sw}><path d="M88 52C100 30 112 6 128 -24C134 -8 150 26 162 52Z" fill="#5b3e96"/><path d="M76 50C96 40 152 40 174 50C152 58 96 58 76 50Z" fill="#5b3e96"/><path d="M124 10l2.4 5 5.4.8-4 3.8 1 5.4-4.8-2.6-4.8 2.6 1-5.4-4-3.8 5.4-.8z" fill="#ffd23f" stroke="none"/><circle cx="140" cy="32" r="2.4" fill="#ffd23f" stroke="none"/></g>`,
      hand:`<path d="M${f(hx+1)} ${f(hy+40)}L${f(hx+8)} ${f(hy-34)}" stroke="#7a5a3a" stroke-width="${f(Math.max(5,SW*2.4))}" stroke-linecap="round"/><path transform="translate(${f(hx+9)} ${f(hy-44)})" d="M0 -11L3.4 -3.6L11 -3L5.2 2.4L7 10L0 6L-7 10L-5.2 2.4L-11 -3L-3.4 -3.6Z" fill="#ffd23f" ${sw}/>`}
  }[outfit]||{};
  const hat=O.hat!==undefined?O.hat:PANAMA,hatBack=O.hat!==undefined?'':HATFILL;
  /* greeting bubble in the test's language */
  let bubble='';
  if(say&&!head){
    const fs=Math.max(15,11.5*(bx[2]-bx[0]+80)/size),tw=kadoMeasure(say,fs),bw=Math.max(fs*3,tw+fs*1.5),x0=176,bh=fs*1.9,y0=Math.min(-2,26-bh);
    bubble=`<g><path d="M${x0+10} ${y0}H${f(x0+bw-10)}Q${f(x0+bw)} ${y0} ${f(x0+bw)} ${y0+10}V${y0+bh-10}Q${f(x0+bw)} ${y0+bh} ${f(x0+bw-10)} ${y0+bh}H${x0+22}L${x0+6} ${f(y0+bh+12)}L${x0+12} ${f(y0+bh)}H${x0+10}Q${x0} ${y0+bh} ${x0} ${y0+bh-10}V${y0+10}Q${x0} ${y0} ${x0+10} ${y0}Z" fill="${W}" ${sw}/><text x="${f(x0+bw/2)}" y="${f(y0+bh*.68)}" font-size="${f(fs)}" font-weight="700" font-family="Roboto,Arial,sans-serif" text-anchor="middle" fill="${K}"${/[\u0590-\u06FF]/.test(say)?' direction="rtl"':''}>${esc(say)}</text></g>`;
    bx[1]=Math.min(bx[1],y0-4);bx[2]=Math.max(bx[2],x0+bw+4);
  }
  const vw=bx[2]-bx[0],vh=bx[3]-bx[1];
  const cls=`kado-svg pose-${pose}${pose==='cheer'?'':' kado-bob'}`;
  const body=`<clipPath id="kb${++kadoUid}"><path d="${OUT}"/></clipPath><path d="${OUT}" fill="${LI}" stroke="${OL}" stroke-width="8.4" clip-path="url(#kb${kadoUid})"/><ellipse cx="123" cy="155.6" rx="31.7" ry="30.3" fill="${PIT}"/>${O.belly||''}`;
  const parts=head
    ?`${O.back||''}${hatBack}${body}${O.mask||''}${glasses}${eyes}${O.lower?O.lower:mouth}${hat}`
    :`${O.back||''}${hatBack}${legs}${body}${O.mask||''}${glasses}${eyes}${O.lower?O.lower:mouth}${hat}${armsFront}${handsSvg}${O.hand||''}${bubble}`;
  return `<svg class="${cls}"${head?' style="overflow:hidden"':''} viewBox="${bx[0]} ${bx[1]} ${vw} ${vh}" width="${size}" height="${Math.round(size*vh/vw)}" role="img" aria-label="${label('ui_0')}">${parts}</svg>`;
}
/* fun result persona per level; Kado wears the matching outfit */
const confetti=()=>Array.from({length:16},(_,k)=>{const a=k/16*Math.PI*2,r=60+Math.random()*55;return `<i style="--x:${(Math.cos(a)*r).toFixed(0)}px;--y:${(Math.sin(a)*r).toFixed(0)}px;--r:${(Math.random()*360).toFixed(0)}deg;background:${['#d3d360','#ffffff','#ffd23f','#e9967a'][k%4]};animation-delay:${(Math.random()*.15).toFixed(2)}s"></i>`}).join('');
root.querySelectorAll('[data-kado]').forEach(el=>el.innerHTML=kado({pose:el.dataset.kado,mood:el.dataset.mood||'smile',size:+el.dataset.size||100}));
const CEFR=data.scale.map((row,i)=>({lv:esc(row.code),name:esc(row.heading),english:row.english?esc(row.english):'',can:esc(row.detail),tier:'AABBCC'[i]}));
const TEST_LV=data.blocks;
root.style.setProperty('--level-count',TEST_LV.length||5);
const blockAt=i=>TEST_LV.findIndex(block=>i>=block.start && i<block.start+block.count);
const threshold=b=>Math.ceil(TEST_LV[b].count*data.pass/100);
const keys=()=>Math.min(9,data.questions[state.i][2].length);
const phrase=list=>esc(list[Math.floor(Math.random()*list.length)]||'').replaceAll('{keys}',keys());
function cheer(i,n){
  const rem=n-i-1;
  if(rem===1)return label('ui_1');
  if(rem>1&&rem<=3)return label('ui_47',{rem:rem});
  if(i===Math.floor(n/2)-1)return label('ui_2');
  return phrase(data.cheers);
}
const sec=k=>esc(data.categories[k]);
const persona=lv=>{
  const item=data.cast[['A1','A2','B1','B2','C1'].indexOf(lv)];
  return {o:item.costume,pose:'cheer',t:esc(item.heading),d:esc(item.detail)};
};
const READ_MS=4000; /* how long Kado's phrase stays; the «Далі» button moves on at once */
let nextTimer=0;
const quiz=$('#quiz');
let state;
function shuffle(a){for(let i=a.length-1;i>0;i--){const j=Math.floor(Math.random()*(i+1));[a[i],a[j]]=[a[j],a[i]]}return a}
function newState(){
  clearTimeout(nextTimer);
  return {step:'start',i:0,answers:[],order:(TESTS[lang.slug]||[]).map(q=>shuffle(q[2].map((_,k)=>k))),lock:false};
}
function blockScores(){
  const qs=TESTS[lang.slug];
  return TEST_LV.map(({start,count})=>qs.slice(start,start+count).filter((q,k)=>state.answers[start+k]===q[3]).length);
}
/* Use the configured percentage for each block. One weak level is forgiven when the level right
   above it is passed, so a single unlucky block does not sink a strong result. */
function levelFrom(sc){
  let lvl=-1,forgiven=null;
  for(let b=0;b<sc.length;b++){
    if(sc[b]>=threshold(b)){lvl=b;continue}
    if(forgiven===null&&b+1<sc.length&&sc[b+1]>=threshold(b+1)){forgiven=b;continue}
    break;
  }
  return {idx:Math.max(lvl,0),beginner:lvl<0,forgiven};
}
function shelf(upto,animate){
  return `<div class="shelf" aria-label="${label('ui_3')}">${TEST_LV.map((c,k)=>{
    const p=persona(c.lv),on=k<=upto;
    return `<div class="slot${on?' on':''}${on&&animate?' fresh':''}" style="${on&&animate?`animation-delay:${k*.12}s`:''}" title="${on?p.t:label('ui_4')}">${on?kado({pose:p.pose,mood:'cheer',size:32,outfit:p.o}):'<span>?</span>'}<small>${LV(c.lv)}</small></div>`;
  }).join('')}</div>`;
}
function progress(){
  const cur=blockAt(state.i);
  return `<div class="blocks" role="progressbar" aria-valuemin="0" aria-valuemax="${data.questions.length}" aria-valuenow="${state.i}">${TEST_LV.map((c,b)=>`<div class="blk${b===cur?' cur':''}"><span>${LV(c.lv)}</span><div class="segs">${Array.from({length:c.count},(_,k)=>{const idx=c.start+k;return `<i class="${idx===state.i?'now':state.answers[idx]===-1?'skip':idx<state.i?'done':''}"></i>`}).join('')}</div></div>`).join('')}</div>`;
}
function tipFor(i,n){
  if(i===n-1)return label('ui_5');
  if(i===0)return label('ui_6').replaceAll('{keys}',keys());
  if(TEST_LV[blockAt(i)].start===i)return label('ui_7');
  if(i===Math.floor(n/2))return label('ui_8');
  return phrase(data.tips);
}
/* put the top of the question right under the sticky header, so nobody has to scroll every time */
function scrollToQuiz(){const d=quiz.getBoundingClientRect().top-document.querySelector('.ed-header').getBoundingClientRect().bottom-8;if(Math.abs(d)>4)window.scrollBy({top:d,behavior:'smooth'})}
function goNext(){clearTimeout(nextTimer);state.lock=false;advance()}
function readPhrase(){
  quiz.querySelector('.quiz-nav').classList.add('reading');
  const nx=$('#q-skip');nx.textContent=label('ui_9')+' →';nx.classList.remove('ghost');nx.title='';
  nextTimer=setTimeout(goNext,READ_MS);
}

function pick(k){
  if(state.lock || !state.order[state.i].includes(k))return;
  state.answers[state.i]=k;state.lock=true;
  quiz.querySelectorAll('.opt').forEach(b=>{const on=+b.dataset.k===k;b.setAttribute('aria-checked',on);b.classList.toggle('picked',on)});
  const bl=quiz.querySelector('.q-blank');
  if(bl){bl.textContent=TESTS[lang.slug][state.i][2][k];bl.classList.add('filled')}
  const coach=$('#coach');
  if(coach){coach.innerHTML=`${kado({pose:'wave',mood:'happy',size:46})}<span class="say">${cheer(state.i,TESTS[lang.slug].length)}</span>`;coach.classList.add('pop')}
  readPhrase();
}
function skipQ(){
  if(state.lock){goNext();return}
  state.answers[state.i]=-1;state.lock=true;
  const coach=$('#coach');
  if(coach){coach.innerHTML=`${kado({pose:'think',mood:'think',size:46})}<span class="say">${label('ui_10')}</span>`;coach.classList.add('pop')}
  readPhrase();
}
function advance(){
  if(state.i<TESTS[lang.slug].length-1)state.i++;
  else state.step='result';
  renderQuiz();scrollToQuiz();
}

function renderQuiz(){
  const qs=TESTS[lang.slug];
  quiz.classList.toggle('in-q',!!qs&&state.step==='q');
  const n=qs.length;
  if(state.step==='start'){
    quiz.innerHTML=`
      <div class="quiz-start">
        <div style="display:grid;gap:18px">
          <div class="kado-line">${kado({pose:'wave',mood:'happy',size:132,say:lang.hello||'Привіт!'})}<p class="say">${label('ui_48',{city:esc(lang.city),ins:esc(lang.ins),destination:esc(lang.destination),en:esc(lang.en)})}</p></div>
          <h2>${label('ui_11')}</h2>
          <p class="lead">${label('ui_12')}</p>
          <div class="btn-row"><button class="btn" type="button" id="q-start">${label('ui_13')} <span class="arr">→</span></button></div>
        </div>
        <div class="parts">
          <div><b>${n}</b><span>${label('ui_14')}</span></div>
          <div><b>${TEST_LV.length}</b><span>${label('ui_15',{first:esc(TEST_LV[0].level),last:esc(TEST_LV[TEST_LV.length-1].level)})}</span></div>
          <div><b class="tbc">~${lang.minutes}</b><span>${label('ui_16')}</span></div>
          <div><b>${TEST_LV.length}</b><span>${label('ui_17')}</span></div>
        </div>
      </div>`;
    $('#q-start').onclick=()=>{state.step='q';renderQuiz();scrollToQuiz()};
    return;
  }
  if(state.step==='q'){
    const q=qs[state.i],ord=state.order[state.i],sel=state.answers[state.i],b=blockAt(state.i);
    const dir=lang.iso==='ar'?'rtl':'auto';
    quiz.innerHTML=`
      <div class="quiz-top"><span class="chap">${label('ui_18')} ${b+1} ${label('ui_19')} ${TEST_LV.length} · ${esc(TEST_LV[b].chapter)}</span><span class="qcount">${state.i+1} / ${n}</span></div>
      ${progress()}
      <div class="q-wrap">
        <span class="q-hint">${sec(q[0])} · ${q[0]==='r'?label('ui_20'):label('ui_21')}</span>
        ${q[4]?`<p class="q-passage" lang="${lang.iso}" dir="${dir}">${esc(q[4])}</p>`:''}
        <p class="q-text" lang="${lang.iso}" dir="${dir}">${esc(q[1]).replace('___',sel>=0?`<span class="q-blank filled">${esc(q[2][sel])}</span>`:'<span class="q-blank"></span>')}</p>
        <div class="options" role="radiogroup">
          ${ord.map((k,pos)=>`<button type="button" class="opt" role="radio" aria-checked="${sel===k}" data-k="${k}" lang="${lang.iso}" dir="${dir}"><kbd>${pos+1}</kbd>${esc(q[2][k])}</button>`).join('')}
        </div>
      </div>
      <div class="quiz-nav">
        <span class="q-btns"><button class="btn ghost small" type="button" id="q-back" ${state.i===0?'disabled':''}>← ${label('ui_22')}</button><button class="btn ghost small" type="button" id="q-skip" title="${label('ui_23')}">${label('ui_24')} →</button></span>
        <span class="coach" id="coach">${kado({pose:'think',mood:'think',size:46})}<span class="say">${tipFor(state.i,n)}</span></span>
      </div>`;
    quiz.querySelectorAll('.opt').forEach(b=>b.onclick=()=>pick(+b.dataset.k));
    $('#q-back').onclick=()=>{clearTimeout(nextTimer);state.lock=false;state.i--;renderQuiz()};
    $('#q-skip').onclick=skipQ;
    return;
  }
  renderResult();
}

/* mistakes review shown under the result: what was picked and what was right */
function review(){
  const qs=TESTS[lang.slug],dir=lang.iso==='ar'?'rtl':'auto';
  const wrong=qs.map((q,i)=>[q,i]).filter(([q,i])=>state.answers[i]!==q[3]);
  if(!wrong.length)return `<div class="review"><div class="review-head"><h3>${label('ui_25')}</h3></div><p class="lead">${label('ui_26')}</p></div>`;
  return `<div class="review">
    <div class="review-head"><h3>${label('ui_27')}</h3><span class="count">${wrong.length} ${label('ui_28')} ${qs.length}</span></div>
    <ol class="mistakes">${wrong.map(([q,i])=>{
      const b=blockAt(i),mine=state.answers[i]===-1?label('ui_29'):state.answers[i]===undefined?label('ui_30'):q[2][state.answers[i]],ok=q[2][q[3]];
      const text=q[0]==='r'?esc(q[1]):esc(q[1]).replace('___',`<span class="m-fill">${esc(ok)}</span>`);
      return `<li><span class="m-tag">${LV(TEST_LV[b].lv)} · ${sec(q[0])}</span><p class="m-q" lang="${lang.iso}" dir="${dir}">${text}</p><p class="m-ans" lang="${lang.iso}" dir="${dir}"><span class="m-mine">✕ ${esc(mine)}</span><span class="m-ok">✓ ${esc(ok)}</span></p></li>`;
    }).join('')}</ol>
  </div>`;
}
function renderResult(){
  const qs=TESTS[lang.slug];
  const sc=blockScores(),{idx,beginner,forgiven}=levelFrom(sc);
  const c=CEFR[TEST_LV[idx].index],lv=TEST_LV[idx].lv,p=persona(lv);
  const total=sc.reduce((a,b)=>a+b,0);
  const secs=['g','v','r'].map(s=>{
    const list=qs.map((q,i)=>[q,i]).filter(([q])=>q[0]===s);
    return [sec(s),list.filter(([q,i])=>state.answers[i]===q[3]).length,list.length];
  });
  const note=forgiven!==null
    ?label('ui_49',{LVTESTLVforgivenlv:LV(TEST_LV[forgiven].lv),LVTESTLVforgivenNextlv:LV(TEST_LV[forgiven+1].lv)}):'';
  const begin=beginner?`<p>${label('ui_31')}</p>`:'';
  quiz.innerHTML=`
    <div class="quiz-top">${shelf(idx,true)}<span class="chap">${label('ui_32')}</span></div>
    <div class="result">
      <div class="level-card">
        <span class="confetti" aria-hidden="true">${confetti()}</span>
        <span class="level-kado" aria-hidden="true">${kado({pose:p.pose,mood:'cheer',size:130,outfit:p.o})}</span>
        <span class="eyebrow">${label('ui_50',{gen:esc(lang.gen),en:esc(lang.en)})}</span>
        <span class="lv">${LV(lv)}</span>
        <span class="lv-name">${lang.scale_name!=='CEFR'?`${scaleName()} · ${label('ui_33')}`:c.name}</span>
        <span class="score">${label('ui_51',{total:total,qslength:qs.length})}</span>
        <div class="scale" aria-label="${label('ui_34')} ${scaleName()}">
          ${TEST_LV.map((x,k)=>`<div class="${k<idx?'on':''}${k===idx?' here':''}"><i></i>${LV(x.lv)}</div>`).join('')}
        </div>
      </div>
      <div class="res-body">
        <div class="persona">
          <span class="eyebrow">${label('ui_35')}</span>
          <h3 class="persona-title">${label('ui_52',{pt:p.t})}</h3>
          <p>${p.d}</p>
          ${begin}
          <button class="btn ghost small" type="button" id="share">${label('ui_36')}</button>
        </div>
        <div style="display:grid;gap:12px">
          <h3>${label('ui_37')}</h3>
          <div class="lvl-scores" aria-label="${label('ui_38')}">
            ${TEST_LV.map((x,b)=>`<div class="${b<=idx&&!(beginner&&b===0)?'ok':''}"><span class="bar"><i style="height:${sc[b]/x.count*100}%"></i></span><b>${LV(x.lv)}</b><small>${sc[b]}/${x.count}</small></div>`).join('')}
          </div>
          <p class="small-muted">${label('ui_53',{pass:data.pass})}${note?' '+note:''}</p>
        </div>
        <div style="display:grid;gap:8px"><h3>${label('ui_39')}</h3><p style="color:var(--muted)">${esc(data.results[idx] || c.can)}</p></div>
        <div class="sec-scores">
          ${secs.filter(([, ,all])=>all).map(([s,ok,all])=>`<div><span>${s}</span><span class="track"><i style="width:${ok/all*100}%"></i></span><span>${ok}/${all}</span></div>`).join('')}
        </div>
        <button class="btn" type="button" data-open-modal>${label('ui_40')} <span class="arr">→</span></button>
        <div class="result-links"><button class="btn ghost small" type="button" id="q-again">${label('ui_41')}</button>${data.hub?`<a class="btn ghost small" href="${esc(data.hub)}" data-view-link="hub">${label('ui_42')}</a>`:''}</div>
      </div>
    </div>
    ${review()}`;
  $('#share').onclick=async e=>{
    const msg=label('ui_54',{gen:esc(lang.gen),LVlv:LV(lv),scaleName:scaleName(),pt:p.t,en:esc(lang.en)});
    try{await navigator.clipboard.writeText(msg);e.target.textContent=label('ui_43')}
    catch(_){e.target.outerHTML=`<p class="small-muted" style="user-select:all">${esc(msg)}</p>`}
  };
  $('#q-again').onclick=()=>{state=newState();renderQuiz()};
  const course=root.querySelector('select[name=course_language]');
  course.value=lang.name;course.dispatchEvent(new Event('change'));
  root.querySelector('select[name=level]').value=TEST_LV[idx].level;
}

if (!lang) {
$('#cast').innerHTML=CEFR.slice(0,5).map((c,i)=>{const p=persona(["A1","A2","B1","B2","C1"][i]);return `<div class="cast-item">${kado({pose:p.pose,mood:'cheer',size:84,outfit:p.o})}<b>${c.lv}</b><span>${p.t}</span></div>`}).join('');
{const el=$('#band-kado');if(el){const his=LANGS.map(l=>l.hello).filter(Boolean);let k=0;const bandHi=()=>{el.innerHTML=kado({pose:'wave',mood:'happy',size:140,say:his[k++%his.length]})};bandHi();if(!matchMedia('(prefers-reduced-motion: reduce)').matches)setInterval(bandHi,2200)}}
const ladBtns=[...document.querySelectorAll('#ladder button')],ladK=$('#ladder-kado');
function ladderTo(i,talk){
  ladBtns.forEach((b,k)=>b.classList.toggle('here',k===i));
  ladK.style.left=((i+.5)/6*100)+'%';
  ladK.style.bottom=ladBtns[i].style.height;
  ladK.innerHTML=kado({pose:i>=3?'cheer':'wave',mood:i>=3?'cheer':'happy',size:62});
}
ladBtns.forEach((b,i)=>{b.onmouseenter=b.onfocus=b.onclick=()=>ladderTo(i,true)});
ladderTo(2,false);

$('#cefr-body').innerHTML=CEFR.map(c=>`<tr><td><span class="lvl-chip t-${c.tier}">${c.lv}</span></td><td class="name">${c.name}${c.english?'<small>'+c.english+'</small>':''}</td><td class="can">${c.can}</td></tr>`).join('');

} else if (data.questions.length > 0) {
    state=newState();
    renderQuiz();
    document.addEventListener('keydown',e=>{
        if(state.step!=='q'||e.altKey||e.ctrlKey||e.metaKey||e.repeat ||
           e.target.closest('input,select,textarea,[contenteditable=true],.popup')) return;
        if(/^[1-9]$/.test(e.key) && +e.key<=keys()) pick(state.order[state.i][+e.key-1]);
        else if(/^[sі]$/i.test(e.key)) skipQ();
    });
}
const header = document.querySelector('.ed-header');
const alignSections = () => root.style.setProperty('--tests-offset', (header.offsetHeight+12)+'px');
alignSections();
new ResizeObserver(alignSections).observe(header);
root.addEventListener('click', e=>{
    const target = e.target.closest('a[href="#choose"],a[href="#ed-test-trial"],[data-open-modal]');
    if (!target) return;
    e.preventDefault();
    e.stopPropagation();
    const section = $(target.getAttribute('href') || '#ed-test-trial');
    window.scrollBy({top:section.getBoundingClientRect().top-header.getBoundingClientRect().bottom-12,
        behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'});
},true);
const form = root.querySelector('form[data-trial]');
if(form){
    const select=form.elements.course_language;
    const levels=form.elements.level;
    const refresh=()=>{
        const scale=LANGS[select.selectedIndex]?.levels || [];
        levels.length=1;
        scale.forEach(x=>levels.add(new Option(x,x)));
    };
    select.onchange=refresh;
    refresh();
    form.onsubmit=async e=>{
        e.preventDefault();
        if (form.querySelector('[type=submit]').disabled) return;
        const status=form.querySelector('[role=status]');
        const submit=form.querySelector('[type=submit]');
        if(form.elements.phone.value.replace(/\D/g,'').length<9){
            status.textContent=label('ui_44');return;
        }
        submit.disabled=true;
        try{
            // initUtmAutofill runs in the capture phase. Keep its fields, including gclid.
            const body=new FormData(form);
            const res=await fetch(form.getAttribute('action'),{method:'POST',credentials:'same-origin',body});
            if(!res.ok || (await res.text()).trim()!=='1') throw Error();
            status.textContent=label('ui_45');
            form.reset();refresh();
        }catch{
            status.textContent=label('ui_46');
        }finally{submit.disabled=false}
    };
}
})();
