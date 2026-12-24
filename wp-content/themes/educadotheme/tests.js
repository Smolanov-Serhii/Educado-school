(() => {
'use strict';
const root = document.querySelector('.ed-tests');
if (!root) return;
const data = JSON.parse(document.querySelector('[data-test-config]').textContent);
const $ = s=>root.querySelector(s);
const lang=data.info;
const LANGS=data.languages;
const isEn=()=>data.en;
const t=(uk,en)=>isEn()?en:uk;
const TESTS=lang ? {[lang.slug]:data.questions} : {};
const SCALES={ja:{name:'JLPT',lv:{A1:'N5',A2:'N4',B1:'N3',B2:'N2',C1:'N1'}},zh:{name:'HSK',lv:{A1:'HSK 1',A2:'HSK 2',B1:'HSK 3',B2:'HSK 4',C1:'HSK 5–6'}}};
const scaleName=()=>(SCALES[lang.iso]||{name:'CEFR'}).name;
const LV=cefr=>((SCALES[lang.iso]||{}).lv||{})[cefr]||cefr;
const CEFR=[
  {lv:'A1',en:'Beginner',name:'Початковий',can:'Розумієш і вживаєш прості фрази. Можеш представитися, сказати, звідки ти, і відповісти на базові питання про себе.',tier:'A'},
  {lv:'A2',en:'Elementary',name:'Елементарний',can:'Говориш на знайомі теми: покупки, робота, родина. Розумієш короткі оголошення й прості листи.',tier:'A'},
  {lv:'B1',en:'Intermediate',name:'Середній',can:'Впораєшся в більшості ситуацій під час подорожі. Можеш розповісти про досвід і пояснити свою думку.',tier:'B'},
  {lv:'B2',en:'Upper-Intermediate',name:'Вище середнього',can:'Вільно спілкуєшся з носіями без великих зусиль. Розумієш статті та фільми на загальні теми.',tier:'B'},
  {lv:'C1',en:'Advanced',name:'Просунутий',can:'Користуєшся мовою гнучко в роботі й навчанні. Розумієш складні тексти і підтекст.',tier:'C'},
  {lv:'C2',en:'Proficiency',name:'Досконалий',can:'Розумієш практично все, що чуєш і читаєш. Висловлюєшся точно, розрізняючи тонкі відтінки значень.',tier:'C'}
];
const CEFR_EN={
  A1:{name:'Beginner',can:'You understand and use simple phrases. You can introduce yourself, say where you are from and answer basic questions about yourself.'},
  A2:{name:'Elementary',can:'You can talk about familiar topics such as shopping, work and family. You understand short notices and simple letters.'},
  B1:{name:'Intermediate',can:'You can handle most situations while travelling. You can talk about your experience and explain your opinion.'},
  B2:{name:'Upper-Intermediate',can:'You communicate with native speakers without much effort. You understand articles and films on general topics.'},
  C1:{name:'Advanced',can:'You use the language flexibly at work and in your studies. You understand complex texts and what is written between the lines.'}
};
const esc=s=>String(s).replace(/[<>&]/g,c=>({'<':'&lt;','>':'&gt;','&':'&amp;'}[c]));
const KADO_HI={en:'Hello!',de:'Hallo!',pl:'Cześć!',es:'¡Hola!',fr:'Salut !',it:'Ciao!',ja:'こんにちは！',zh:'你好！',ar:'مرحبا!',uk:'Привіт!'};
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
    bubble=`<g><path d="M${x0+10} ${y0}H${f(x0+bw-10)}Q${f(x0+bw)} ${y0} ${f(x0+bw)} ${y0+10}V${y0+bh-10}Q${f(x0+bw)} ${y0+bh} ${f(x0+bw-10)} ${y0+bh}H${x0+22}L${x0+6} ${f(y0+bh+12)}L${x0+12} ${f(y0+bh)}H${x0+10}Q${x0} ${y0+bh} ${x0} ${y0+bh-10}V${y0+10}Q${x0} ${y0} ${x0+10} ${y0}Z" fill="${W}" ${sw}/><text x="${f(x0+bw/2)}" y="${f(y0+bh*.68)}" font-size="${f(fs)}" font-weight="700" font-family="Roboto,Arial,sans-serif" text-anchor="middle" fill="${K}"${/[\u0590-\u06FF]/.test(say)?' direction="rtl"':''}>${say}</text></g>`;
    bx[1]=Math.min(bx[1],y0-4);bx[2]=Math.max(bx[2],x0+bw+4);
  }
  const vw=bx[2]-bx[0],vh=bx[3]-bx[1];
  const cls=`kado-svg pose-${pose}${pose==='cheer'?'':' kado-bob'}`;
  const body=`<clipPath id="kb${++kadoUid}"><path d="${OUT}"/></clipPath><path d="${OUT}" fill="${LI}" stroke="${OL}" stroke-width="8.4" clip-path="url(#kb${kadoUid})"/><ellipse cx="123" cy="155.6" rx="31.7" ry="30.3" fill="${PIT}"/>${O.belly||''}`;
  const parts=head
    ?`${O.back||''}${hatBack}${body}${O.mask||''}${glasses}${eyes}${O.lower?O.lower:mouth}${hat}`
    :`${O.back||''}${hatBack}${legs}${body}${O.mask||''}${glasses}${eyes}${O.lower?O.lower:mouth}${hat}${armsFront}${handsSvg}${O.hand||''}${bubble}`;
  return `<svg class="${cls}"${head?' style="overflow:hidden"':''} viewBox="${bx[0]} ${bx[1]} ${vw} ${vh}" width="${size}" height="${Math.round(size*vh/vw)}" role="img" aria-label="${t('Кадо','Kado')}">${parts}</svg>`;
}
const PERSONA_EN={
  A1:{t:'Beginner Hero',d:'The sword is already in your hand and the adventure is just beginning. Every new word gives you +1 strength.'},
  A2:{t:'Superman',d:'You fly through simple conversations: cafés, shops, meeting new people. Next mission: save the past tense.'},
  B1:{t:'Pilot',d:'Your plane can take you anywhere: trips, new friends, work emails. Time to gain altitude in grammar.'},
  B2:{t:'Detective',d:'You notice every detail and understand native speakers without a translator. All that is left is to crack the case of the idioms.'},
  C1:{t:'Ninja',d:'Quietly and smoothly, you use the language almost like your own. Nobody will guess you are not a native speaker.'}
};
/* fun result persona per level; Kado wears the matching outfit */
const PERSONA={
  A1:{o:'hero',pose:'cheer',t:'Герой-початківець',d:'Меч уже в руці, а пригоди тільки починаються. Кожне нове слово додає +1 до сили.'},
  A2:{o:'super',pose:'cheer',t:'Супермен',d:'Легко злітаєш над простими розмовами: кафе, магазин, знайомство. Наступна місія: врятувати минулий час.'},
  B1:{o:'pilot',pose:'wave',t:'Пілот',d:'Твій літак долетить куди завгодно: подорожі, нові знайомства, листи по роботі. Час набирати висоту в граматиці.'},
  B2:{o:'detective',pose:'point',t:'Детектив',d:'Помічаєш кожну деталь і розумієш носіїв без перекладача. Лишилось розкрити справу ідіом.'},
  C1:{o:'ninja',pose:'point',t:'Ніндзя',d:'Тихо й непомітно користуєшся мовою майже як рідною. Ніхто й не здогадається, що ти не носій.'},
  C2:{o:'wizard',pose:'cheer',t:'Чарівник',d:'Слова слухаються тебе, як заклинання. Ти вже на самій вершині шкали.'}
};
const confetti=()=>Array.from({length:16},(_,k)=>{const a=k/16*Math.PI*2,r=60+Math.random()*55;return `<i style="--x:${(Math.cos(a)*r).toFixed(0)}px;--y:${(Math.sin(a)*r).toFixed(0)}px;--r:${(Math.random()*360).toFixed(0)}deg;background:${['#d3d360','#ffffff','#ffd23f','#e9967a'][k%4]};animation-delay:${(Math.random()*.15).toFixed(2)}s"></i>`}).join('');
root.querySelectorAll('[data-kado]').forEach(el=>el.innerHTML=kado({pose:el.dataset.kado,mood:el.dataset.mood||'smile',size:+el.dataset.size||100}));
const CHAPTERS=['Знайомство з Кадо','Прогулянка містом','Велика подорож','Ресторан Кадо','Сміливий бізнес'];
const TEST_LV=CEFR.slice(0,CHAPTERS.length); /* the test covers A1–C1; CEFR keeps C2 for the hub table */
/* after each answer: never judge it (the answer may be wrong), just keep the mood light and moving */
const CHEERS=['Записав! Летимо далі','Кадо вже гортає наступну сторінку','Не поспішай, Кадо нікуди не тікає','Кадо зробив ковток чаю і чекає','Відповідь у кишені, рухаємось','Кадо поправив капелюх і чекає на тебе','Наступне питання вже розминається','Глибокий вдих, і далі','Кадо тримає для тебе місце в черзі','Ми тебе чекаємо, без жодного таймера'];
function cheer(i,n){
  const rem=n-i-1;
  if(rem===1)return t('Попереду останнє питання!','One last question to go!');
  if(rem>1&&rem<=3)return t(`Ще ${rem} питання, і фініш!`,`${rem} more questions to the finish!`);
  if(i===Math.floor(n/2)-1)return t('Половина позаду, ми на екваторі!','Halfway there, we’re at the equator!');
  return t(CHEERS,CHEERS_EN)[Math.floor(Math.random()*CHEERS.length)];
}
const TIPS=['Можна відповідати клавішами 1–4','Не поспішай, таймера немає','Не знаєш? Натисни «Пропустити»','Кадо поруч, якщо що'];
const CHAPTERS_EN=['Meeting Kado','A walk around the city','The big trip','Kado’s restaurant','A bold business'];
const CHEERS_EN=['Got it! On we fly','Kado is already turning the page','Take your time, Kado isn’t going anywhere','Kado took a sip of tea and is waiting','Answer in the pocket, moving on','Kado straightened his hat and is waiting for you','The next question is already warming up','Deep breath, and on we go','Kado is saving you a place in the queue','We’re waiting for you, no timer at all'];
const TIPS_EN=['You can answer with keys 1–4','Take your time, there is no timer','Not sure? Press “Skip”','Kado is right here if you need him'];
const SEC_UK={g:'Граматика',v:'Лексика',r:'Читання'},SEC_EN={g:'Grammar',v:'Vocabulary',r:'Reading'};
const sec=k=>t(SEC_UK,SEC_EN)[k];
const persona=lv=>isEn()?{...PERSONA[lv],...PERSONA_EN[lv]}:PERSONA[lv];
const PER=5,PASS=3;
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
  return TEST_LV.map((_,b)=>qs.slice(b*PER,b*PER+PER).filter((q,k)=>state.answers[b*PER+k]===q[3]).length);
}
/* Climb from A1: a level counts at 3 of 5. One weak level is forgiven when the level right
   above it is passed, so a single unlucky block does not sink a strong result. */
function levelFrom(sc){
  let lvl=-1,forgiven=null;
  for(let b=0;b<sc.length;b++){
    if(sc[b]>=PASS){lvl=b;continue}
    if(forgiven===null&&b+1<sc.length&&sc[b+1]>=PASS){forgiven=b;continue}
    break;
  }
  return {idx:Math.max(lvl,0),beginner:lvl<0,forgiven};
}
function shelf(upto,animate){
  return `<div class="shelf" aria-label="${t('Костюми Кадо','Kado’s costumes')}">${TEST_LV.map((c,k)=>{
    const p=persona(c.lv),on=k<=upto;
    return `<div class="slot${on?' on':''}${on&&animate?' fresh':''}" style="${on&&animate?`animation-delay:${k*.12}s`:''}" title="${on?p.t:t('Ще не розблоковано','Not unlocked yet')}">${on?kado({pose:p.pose,mood:'cheer',size:32,outfit:p.o}):'<span>?</span>'}<small>${LV(c.lv)}</small></div>`;
  }).join('')}</div>`;
}
function progress(){
  const cur=Math.floor(state.i/PER);
  return `<div class="blocks" role="progressbar" aria-valuemin="0" aria-valuemax="25" aria-valuenow="${state.i}">${TEST_LV.map((c,b)=>`<div class="blk${b===cur?' cur':''}"><span>${LV(c.lv)}</span><div class="segs">${Array.from({length:PER},(_,k)=>{const idx=b*PER+k;return `<i class="${idx===state.i?'now':state.answers[idx]===-1?'skip':idx<state.i?'done':''}"></i>`}).join('')}</div></div>`).join('')}</div>`;
}
function tipFor(i,n){
  if(i===n-1)return t('Останнє питання! Кадо вже приміряє костюми','Last question! Kado is already trying on costumes');
  if(i===0)return t('Почнемо з простого. Можна клавішами 1–4','Let’s start simple. You can use keys 1–4');
  if(i%PER===0)return t('Новий розділ, питання стають цікавішими!','New chapter, the questions get more interesting!');
  if(i===Math.floor(n/2))return t('Друга половина, Кадо вже пакує валізу назад','Second half, Kado is packing his suitcase to go home');
  return t(TIPS,TIPS_EN)[i%TIPS.length];
}
/* put the top of the question right under the sticky header, so nobody has to scroll every time */
function scrollToQuiz(){const d=quiz.getBoundingClientRect().top-document.querySelector('.ed-header').getBoundingClientRect().bottom-8;if(Math.abs(d)>4)window.scrollBy({top:d,behavior:'smooth'})}
function goNext(){clearTimeout(nextTimer);state.lock=false;advance()}
function readPhrase(){
  quiz.querySelector('.quiz-nav').classList.add('reading');
  const nx=$('#q-skip');nx.textContent=t('Далі','Next')+' →';nx.classList.remove('ghost');nx.title='';
  nextTimer=setTimeout(goNext,READ_MS);
}

function pick(k){
  if(state.lock)return;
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
  if(coach){coach.innerHTML=`${kado({pose:'think',mood:'think',size:46})}<span class="say">${t('Пропускаємо. Це питання зарахується як без відповіді','Skipping. This question will count as unanswered')}</span>`;coach.classList.add('pop')}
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
          <div class="kado-line">${kado({pose:'wave',mood:'happy',size:132,say:KADO_HI[lang.iso]||'Привіт!'})}<p class="say">${t(`Я <b>Кадо</b>, і я їду ${esc(lang.city)}! Допоможеш мені з ${esc(lang.ins)} мовою? А в кінці я покажу, хто ти: герой, супермен чи ніндзя.`,`I’m <b>Kado</b>, and I’m going to ${esc(lang.destination)}! Will you help me with my ${esc(lang.en)}? At the end I’ll show you who you are: a hero, Superman or a ninja.`)}</p></div>
          <h2>${t('Готовий дізнатися свій рівень?','Ready to find out your level?')}</h2>
          <p class="lead">${t('Обирати рівень не треба. Просто відповідай на питання: вони йдуть від простих до складних, а рівень ми визначимо наприкінці. Якщо питання заскладне, обирай варіант, який здається найближчим.','You don’t need to choose a level. Just answer the questions: they go from easy to hard, and we’ll work out your level at the end. If a question is too hard, choose the option that seems closest or skip it.')}</p>
          <div class="btn-row"><button class="btn" type="button" id="q-start">${t('Почати тест','Start the test')} <span class="arr">→</span></button></div>
        </div>
        <div class="parts">
          <div><b>25</b><span>${t('питань про пригоди Кадо','questions about Kado’s adventures')}</span></div>
          <div><b>5</b><span>${t('рівнів','levels')}</span></div>
          <div><b class="tbc">~15</b><span>${t('хвилин на весь тест','minutes for the whole test')}</span></div>
          <div><b>5</b><span>${t('костюмів Кадо, один із них твій','Kado costumes, and one of them is yours')}</span></div>
        </div>
      </div>`;
    $('#q-start').onclick=()=>{state.step='q';renderQuiz();scrollToQuiz()};
    return;
  }
  if(state.step==='q'){
    const q=qs[state.i],ord=state.order[state.i],sel=state.answers[state.i],b=Math.floor(state.i/PER);
    const dir=lang.iso==='ar'?'rtl':'auto';
    quiz.innerHTML=`
      <div class="quiz-top"><span class="chap">${t('Розділ','Chapter')} ${b+1} ${t('з','of')} ${TEST_LV.length} · ${t(CHAPTERS,CHAPTERS_EN)[b]}</span><span class="qcount">${state.i+1} / ${n}</span></div>
      ${progress()}
      <div class="q-wrap">
        <span class="q-hint">${sec(q[0])} · ${q[0]==='r'?t('Прочитай текст і обери відповідь','Read the text and choose the answer'):t('Обери варіант, який підходить','Choose the option that fits')}</span>
        ${q[4]?`<p class="q-passage" lang="${lang.iso}" dir="${dir}">${esc(q[4])}</p>`:''}
        <p class="q-text" lang="${lang.iso}" dir="${dir}">${esc(q[1]).replace('___',sel>=0?`<span class="q-blank filled">${esc(q[2][sel])}</span>`:'<span class="q-blank"></span>')}</p>
        <div class="options" role="radiogroup">
          ${ord.map((k,pos)=>`<button type="button" class="opt" role="radio" aria-checked="${sel===k}" data-k="${k}" lang="${lang.iso}" dir="${dir}"><kbd>${pos+1}</kbd>${esc(q[2][k])}</button>`).join('')}
        </div>
      </div>
      <div class="quiz-nav">
        <span class="q-btns"><button class="btn ghost small" type="button" id="q-back" ${state.i===0?'disabled':''}>← ${t('Назад','Back')}</button><button class="btn ghost small" type="button" id="q-skip" title="${t('Клавіша S','S key')}">${t('Пропустити','Skip')} →</button></span>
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
  if(!wrong.length)return `<div class="review"><div class="review-head"><h3>${t('Розбір помилок','Your mistakes')}</h3></div><p class="lead">${t('Жодної помилки! Кадо аплодує стоячи.','Not a single mistake! Kado is giving you a standing ovation.')}</p></div>`;
  return `<div class="review">
    <div class="review-head"><h3>${t('Розбір помилок','Your mistakes')}</h3><span class="count">${wrong.length} ${t('з','of')} ${qs.length}</span></div>
    <ol class="mistakes">${wrong.map(([q,i])=>{
      const b=Math.floor(i/PER),mine=state.answers[i]===-1?t('пропущено','skipped'):state.answers[i]===undefined?t('без відповіді','no answer'):q[2][state.answers[i]],ok=q[2][q[3]];
      const text=q[0]==='r'?esc(q[1]):esc(q[1]).replace('___',`<span class="m-fill">${esc(ok)}</span>`);
      return `<li><span class="m-tag">${LV(CEFR[b].lv)} · ${sec(q[0])}</span><p class="m-q" lang="${lang.iso}" dir="${dir}">${text}</p><p class="m-ans" lang="${lang.iso}" dir="${dir}"><span class="m-mine">✕ ${esc(mine)}</span><span class="m-ok">✓ ${esc(ok)}</span></p></li>`;
    }).join('')}</ol>
  </div>`;
}
function renderResult(){
  const qs=TESTS[lang.slug];
  const sc=blockScores(),{idx,beginner,forgiven}=levelFrom(sc);
  const c=isEn()?{...CEFR[idx],...CEFR_EN[CEFR[idx].lv]}:CEFR[idx],lv=c.lv,p=persona(lv);
  const total=sc.reduce((a,b)=>a+b,0);
  const secs=['g','v','r'].map(s=>{
    const list=qs.map((q,i)=>[q,i]).filter(([q])=>q[0]===s);
    return [sec(s),list.filter(([q,i])=>state.answers[i]===q[3]).length,list.length];
  });
  const note=forgiven!==null
    ?t(`Рівень ${LV(CEFR[forgiven].lv)} вийшов трохи слабшим, але ${LV(CEFR[forgiven+1].lv)} ти пройшов упевнено, тому ми його зарахували.`,`Level ${LV(CEFR[forgiven].lv)} was a little weaker, but you passed ${LV(CEFR[forgiven+1].lv)} with confidence, so we counted it.`):'';
  const begin=beginner?`<p>${t('Ти на самому початку шляху, і це найкращий момент почати! Викладач на пробному уроці допоможе стартувати з нуля.','You are at the very beginning, and it’s the best time to start! A teacher will help you start from scratch at a trial lesson.')}</p>`:'';
  quiz.innerHTML=`
    <div class="quiz-top">${shelf(idx,true)}<span class="chap">${t('Тест завершено','Test complete')}</span></div>
    <div class="result">
      <div class="level-card">
        <span class="confetti" aria-hidden="true">${confetti()}</span>
        <span class="level-kado" aria-hidden="true">${kado({pose:p.pose,mood:'cheer',size:130,outfit:p.o})}</span>
        <span class="eyebrow">${t(`Твій рівень ${esc(lang.gen)}`,'Your '+esc(lang.en)+' level')}</span>
        <span class="lv">${LV(lv)}</span>
        <span class="lv-name">${SCALES[lang.iso]?`${scaleName()} · ${t('орієнтовно','estimated')}`:isEn()?c.name:`${c.name} · ${c.en}`}</span>
        <span class="score">${t(`${total} з ${qs.length} правильних відповідей`,`${total} of ${qs.length} correct answers`)}</span>
        <div class="scale" aria-label="${t('Шкала','Scale:')} ${scaleName()}">
          ${TEST_LV.map((x,k)=>`<div class="${k<idx?'on':''}${k===idx?' here':''}"><i></i>${LV(x.lv)}</div>`).join('')}
        </div>
      </div>
      <div class="res-body">
        <div class="persona">
          <span class="eyebrow">${t('Твій мовний персонаж','Your language character')}</span>
          <h3 class="persona-title">${t(`Ти — ${p.t}!`,`You are the ${p.t}!`)}</h3>
          <p>${p.d}</p>
          ${begin}
          <button class="btn ghost small" type="button" id="share">${t('Скопіювати результат для друзів','Copy my result for friends')}</button>
        </div>
        <div style="display:grid;gap:12px">
          <h3>${t('Як ти впорався з кожним рівнем','How you did at each level')}</h3>
          <div class="lvl-scores" aria-label="${t('Правильні відповіді по рівнях','Correct answers by level')}">
            ${TEST_LV.map((x,b)=>`<div class="${b<=idx&&!(beginner&&b===0)?'ok':''}"><span class="bar"><i style="height:${sc[b]/PER*100}%"></i></span><b>${LV(x.lv)}</b><small>${sc[b]}/${PER}</small></div>`).join('')}
          </div>
          <p class="small-muted">${t(`Рівень зараховується, якщо правильно хоча б ${PASS} з ${PER} відповідей.`,`A level counts if at least ${PASS} of ${PER} answers are correct.`)}${note?' '+note:''}</p>
        </div>
        <div style="display:grid;gap:8px"><h3>${t('Що варто потренувати','What to practise next')}</h3><p style="color:var(--muted)">${esc(data.results[idx] || c.can)}</p></div>
        <div class="sec-scores">
          ${secs.map(([s,ok,all])=>`<div><span>${s}</span><span class="track"><i style="width:${ok/all*100}%"></i></span><span>${ok}/${all}</span></div>`).join('')}
        </div>
        <button class="btn" type="button" data-open-modal>${t('Перевірити рівень з викладачем','Check my level with a teacher')} <span class="arr">→</span></button>
        <div class="result-links"><button class="btn ghost small" type="button" id="q-again">${t('Пройти ще раз','Take it again')}</button><a class="btn ghost small" href="${data.hub}" data-view-link="hub">${t('Тести з інших мов','Tests in other languages')}</a></div>
      </div>
    </div>
    ${review()}`;
  $('#share').onclick=async e=>{
    const msg=t(`Мій рівень ${esc(lang.gen)} за тестом EDUCADO: ${LV(lv)} (${scaleName()}). Я ${p.t}! А ти хто? educado.school`,`My ${lang.en} level in the EDUCADO test: ${LV(lv)} (${scaleName()}). I’m the ${p.t}! Who are you? educado.school`);
    try{await navigator.clipboard.writeText(msg);e.target.textContent=t('Скопійовано!','Copied!')}
    catch(_){e.target.outerHTML=`<p class="small-muted" style="user-select:all">${esc(msg)}</p>`}
  };
  $('#q-again').onclick=()=>{state=newState();renderQuiz()};
  root.querySelectorAll('select[name=level]').forEach(s=>s.value=LV(lv));
}

if (!lang) {
$('#cast').innerHTML=CEFR.slice(0,5).map(c=>{const p=persona(c.lv);return `<div class="cast-item">${kado({pose:p.pose,mood:'cheer',size:84,outfit:p.o})}<b>${c.lv}</b><span>${p.t}</span></div>`}).join('');
{const el=$('#band-kado');if(el){const his=LANGS.map(l=>KADO_HI[l.iso]).filter(Boolean);let k=0;const bandHi=()=>{el.innerHTML=kado({pose:'wave',mood:'happy',size:140,say:his[k++%his.length]})};bandHi();if(!matchMedia('(prefers-reduced-motion: reduce)').matches)setInterval(bandHi,2200)}}
const ladBtns=[...document.querySelectorAll('#ladder button')],ladK=$('#ladder-kado');
function ladderTo(i,talk){
  ladBtns.forEach((b,k)=>b.classList.toggle('here',k===i));
  ladK.style.left=((i+.5)/6*100)+'%';
  ladK.style.bottom=ladBtns[i].style.height;
  ladK.innerHTML=kado({pose:i>=3?'cheer':'wave',mood:i>=3?'cheer':'happy',size:62});
}
ladBtns.forEach((b,i)=>{b.onmouseenter=b.onfocus=b.onclick=()=>ladderTo(i,true)});
ladderTo(2,false);

$('#cefr-body').innerHTML=CEFR.map(c=>`<tr><td><span class="lvl-chip t-${c.tier}">${c.lv}</span></td><td class="name">${isEn()?c.en:c.name}</td><td class="can">${isEn()?(CEFR_EN[c.lv]?.can||'You understand subtle shades of meaning and express yourself precisely.'):c.can}</td></tr>`).join('');

} else if (data.questions.length === 25) {
    state=newState();
    renderQuiz();
    document.addEventListener('keydown',e=>{
        if(state.step!=='q'||e.altKey||e.ctrlKey||e.metaKey||e.repeat ||
           e.target.closest('input,select,textarea,[contenteditable=true],.popup')) return;
        if(/^[1-4]$/.test(e.key)) pick(state.order[state.i][+e.key-1]);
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
        const scale=SCALES[select.selectedOptions[0]?.dataset.iso];
        levels.length=1;
        (scale?Object.values(scale.lv):TEST_LV.map(c=>c.lv)).forEach(x=>levels.add(new Option(x,x)));
    };
    select.onchange=refresh;
    refresh();
    form.onsubmit=async e=>{
        e.preventDefault();
        if (form.querySelector('[type=submit]').disabled) return;
        const status=form.querySelector('[role=status]');
        const submit=form.querySelector('[type=submit]');
        if(form.elements.phone.value.replace(/\D/g,'').length<9){
            status.textContent=t('Перевір номер телефону','Check your phone number');return;
        }
        submit.disabled=true;
        try{
            // initUtmAutofill runs in the capture phase. Keep its fields, including gclid.
            const body=new FormData(form);
            const res=await fetch(form.getAttribute('action'),{method:'POST',credentials:'same-origin',body});
            if(!res.ok || (await res.text()).trim()!=='1') throw Error();
            status.textContent=t('Дякуємо за заявку!','Thank you for booking!');
            form.reset();refresh();
        }catch{
            status.textContent=t('Не вдалося надіслати заявку. Спробуй ще раз.','Could not send your request. Please try again.');
        }finally{submit.disabled=false}
    };
}
})();
