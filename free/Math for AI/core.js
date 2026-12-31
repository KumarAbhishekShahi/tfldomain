(function(){
"use strict";
/* ================= helpers ================= */
const $=(s,r=document)=>r.querySelector(s), $$=(s,r=document)=>[...r.querySelectorAll(s)];
let _u=0; const uid=()=>'m'+(++_u);
const cv=(el,n)=>getComputedStyle(el||document.documentElement).getPropertyValue(n).trim();
const redraws=[]; const onTheme=f=>redraws.push(f);
try{matchMedia('(prefers-color-scheme: dark)').addEventListener('change',()=>redraws.forEach(f=>f()));}catch(e){}
new MutationObserver(()=>redraws.forEach(f=>f())).observe(document.documentElement,{attributes:true,attributeFilter:['data-theme']});
function rng(seed){return function(){seed|=0;seed=seed+0x6D2B79F5|0;let t=Math.imul(seed^seed>>>15,1|seed);t=t+Math.imul(t^t>>>7,61|t)^t;return((t^t>>>14)>>>0)/4294967296}}
function gauss(r){let u=0;while(!u)u=r();const v=r();return Math.sqrt(-2*Math.log(u))*Math.cos(2*Math.PI*v)}
function setupCanvas(c,w,h){const d=Math.min(window.devicePixelRatio||1,2);c.width=w*d;c.height=h*d;c.style.maxWidth=w+'px';const x=c.getContext('2d');x.setTransform(d,0,0,d,0,0);return x}
const fmt=n=>Math.round(n).toLocaleString('en-US');
const f2=(n,d=2)=>(Math.abs(n)<1e-9?0:n).toFixed(d);
const esc=s=>String(s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
function bench(el,eb,title,inner){el.innerHTML=`<header><span class="eyebrow">${eb}</span><b>${title}</b></header><div class="in">${inner}</div>`}
function range(k,label,min,max,step,val){return `<label class="ctl">${label} <output data-o="${k}">${val}</output><input type="range" id="${uid()}" data-k="${k}" min="${min}" max="${max}" step="${step}" value="${val}"></label>`}
function numIn(k,label,val,min,max,step){return `<label class="ctl">${label}<input type="number" id="${uid()}" data-k="${k}" value="${val}"${min!=null?` min="${min}"`:''}${max!=null?` max="${max}"`:''}${step!=null?` step="${step}"`:''}></label>`}
function seg(name,opts,val){return `<div class="seg" data-seg="${name}" role="group">${opts.map(o=>`<button type="button" data-v="${o[0]}" aria-pressed="${String(o[0])===String(val)}">${o[1]}</button>`).join('')}</div>`}
function bindSeg(el,name,cb){const s=$(`[data-seg="${name}"]`,el);s.addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;$$('button',s).forEach(x=>x.setAttribute('aria-pressed',String(x===b)));cb(b.dataset.v)})}
function setSeg(el,name,v){$$(`[data-seg="${name}"] button`,el).forEach(x=>x.setAttribute('aria-pressed',String(x.dataset.v===String(v))))}
const g=(el,k)=>{const i=$(`[data-k="${k}"]`,el);return i?+i.value:NaN};
const sv=(el,k,v)=>{const i=$(`[data-k="${k}"]`,el);if(i)i.value=v};
const so=(el,k,v)=>{const o=$(`[data-o="${k}"]`,el);if(o)o.textContent=v};
const stat=(label,val,hot)=>`<div class="stat${hot?' hot':''}"><small>${label}</small><span>${val}</span></div>`;
function niceStep(range,n=5){const raw=range/n,mag=Math.pow(10,Math.floor(Math.log10(raw))),nr=raw/mag;return(nr<1.5?1:nr<3?2:nr<7?5:10)*mag}
/* plotting frame: returns mappers and draws grid + axes */
function frame(x,el,W,H,xr,yr,o={}){const p=Object.assign({l:42,r:14,t:14,b:30},o.pad||{});const X=v=>p.l+(v-xr[0])/(xr[1]-xr[0])*(W-p.l-p.r),Y=v=>H-p.b-(v-yr[0])/(yr[1]-yr[0])*(H-p.t-p.b);
 const ln=cv(el,'--line'),mu=cv(el,'--muted');x.font='11px '+cv(el,'--mono');x.lineWidth=1;
 const sx=o.xstep||niceStep(xr[1]-xr[0],o.xn||6),sy=o.ystep||niceStep(yr[1]-yr[0],o.yn||5);
 x.strokeStyle=ln;x.fillStyle=mu;x.textAlign='center';
 for(let v=Math.ceil(xr[0]/sx)*sx;v<=xr[1]+1e-9;v+=sx){x.globalAlpha=.6;x.beginPath();x.moveTo(X(v),p.t);x.lineTo(X(v),H-p.b);x.stroke();x.globalAlpha=1;x.fillText(o.xfmt?o.xfmt(v):+v.toFixed(6),X(v),H-p.b+15)}
 x.textAlign='right';
 for(let v=Math.ceil(yr[0]/sy)*sy;v<=yr[1]+1e-9;v+=sy){x.globalAlpha=.6;x.beginPath();x.moveTo(p.l,Y(v));x.lineTo(W-p.r,Y(v));x.stroke();x.globalAlpha=1;x.fillText(o.yfmt?o.yfmt(v):+v.toFixed(6),p.l-6,Y(v)+4)}
 x.strokeStyle=mu;x.lineWidth=1.3;x.beginPath();const ax=xr[0]<=0&&xr[1]>=0?X(0):p.l,ay=yr[0]<=0&&yr[1]>=0?Y(0):H-p.b;x.moveTo(p.l,ay);x.lineTo(W-p.r,ay);x.moveTo(ax,p.t);x.lineTo(ax,H-p.b);x.stroke();
 if(o.xl){x.textAlign='right';x.fillText(o.xl,W-p.r,H-p.b-6)}if(o.yl){x.textAlign='left';x.fillText(o.yl,p.l+6,p.t+10)}x.textAlign='left';
 return{X,Y,p,iX:px=>xr[0]+(px-p.l)/(W-p.l-p.r)*(xr[1]-xr[0]),iY:py=>yr[0]+(H-p.b-py)/(H-p.t-p.b)*(yr[1]-yr[0])}}
function curve(x,F,f,a,b,col,w=2.5,n=300,dash){x.strokeStyle=col;x.lineWidth=w;x.setLineDash(dash||[]);x.beginPath();let pen=false;for(let i=0;i<=n;i++){const t=a+(b-a)*i/n,v=f(t);if(!isFinite(v)){pen=false;continue}const px=F.X(t),py=F.Y(v);if(py<-2000||py>4000){pen=false;continue}pen?x.lineTo(px,py):x.moveTo(px,py);pen=true}x.stroke();x.setLineDash([])}
function dot(x,px,py,r,col,stroke){x.beginPath();x.arc(px,py,r,0,7);if(stroke){x.strokeStyle=col;x.lineWidth=2;x.stroke()}else{x.fillStyle=col;x.fill()}}
function arrow(x,x0,y0,x1,y1,col,w=2.5){x.strokeStyle=col;x.fillStyle=col;x.lineWidth=w;x.beginPath();x.moveTo(x0,y0);x.lineTo(x1,y1);x.stroke();const a=Math.atan2(y1-y0,x1-x0),h=9;if(Math.hypot(x1-x0,y1-y0)<3)return;x.beginPath();x.moveTo(x1,y1);x.lineTo(x1-h*Math.cos(a-.4),y1-h*Math.sin(a-.4));x.lineTo(x1-h*Math.cos(a+.4),y1-h*Math.sin(a+.4));x.closePath();x.fill()}
function ptr(c,W,H,cb){const at=e=>{const b=c.getBoundingClientRect();return{x:(e.clientX-b.left)/b.width*W,y:(e.clientY-b.top)/b.height*H}};let down=false;
 c.addEventListener('pointerdown',e=>{down=true;try{c.setPointerCapture(e.pointerId)}catch(_){}cb(at(e),'down')});c.addEventListener('pointermove',e=>{if(down)cb(at(e),'move')});const up=()=>{down=false};c.addEventListener('pointerup',up);c.addEventListener('pointercancel',up)}
const sig=z=>1/(1+Math.exp(-z));
function erf(x){const t=1/(1+.3275911*Math.abs(x)),y=1-((((1.061405429*t-1.453152027)*t+1.421413741)*t-.284496736)*t+.254829592)*t*Math.exp(-x*x);return x>=0?y:-y}
const ncdf=z=>.5*(1+erf(z/Math.SQRT2));
let toastT;function toast(msg){const t=$('#toast');t.textContent=msg;t.classList.add('on');clearTimeout(toastT);toastT=setTimeout(()=>t.classList.remove('on'),1800)}
function store(k,v){try{if(v===undefined)return localStorage.getItem(k);localStorage.setItem(k,v)}catch(e){return null}}
const W={};
window.MX={$,$$,uid,cv,onTheme,rng,gauss,setupCanvas,fmt,f2,esc,bench,range,numIn,seg,bindSeg,setSeg,g,sv,so,stat,niceStep,frame,curve,dot,arrow,ptr,sig,erf,ncdf,toast,store,W};

/* ================= shared data ================= */
const DATA=[[1,15],[1.8,17],[2.5,22],[3,23],[3.6,27],[4.2,29],[5,33],[5.8,36],[6.5,40],[7.5,44]];
MX.DATA=DATA;

/* ================= quick checks ================= */
const Q={
notation:['If x = [4, 7, 1], what is Σ xᵢ?',['12','28','7','4'],'4 + 7 + 1 = 12. Σ just means add them all.'],
line:['w = 3 and b = 5. What is ŷ when x = 4?',['17','12','20','35'],'ŷ = 3 × 4 + 5 = 17.'],
explog:['log₂(32) = ?',['5','16','6','4'],'2 × 2 × 2 × 2 × 2 = 32, so you multiply 2 five times.'],
trig:['Two arrows point in exactly the same direction. cos θ is…',['1','0','−1','0.5'],'The angle is 0° and cos 0° = 1: full agreement.'],
shapes:['A batch of 16 grayscale 28×28 images (ignoring the channel) has shape…',['(16, 28, 28)','(28, 28)','(16,)','(28, 16)'],'Batch first, then height and width.'],
vec:['Length of the vector [6, 8]?',['10','14','48','100'],'√(36 + 64) = √100 = 10.'],
dot:['[1, 2, 3] · [4, 0, 1] = ?',['7','12','4','9'],'1×4 + 2×0 + 3×1 = 4 + 0 + 3 = 7.'],
matmul:['Shape of (4 × 3) · (3 × 5)?',['4 × 5','3 × 3','4 × 3','Not allowed'],'Inner 3s match and disappear; outer sizes remain.'],
transform:['A matrix has determinant 0. What happens to areas?',['They flatten to zero: space is squashed onto a line','They double','Nothing changes','They flip sign only'],'det is the area scale factor; 0 means everything collapses.'],
pca:['PCA\'s first component points in the direction of…',['greatest variance (spread)','smallest variance','the x-axis','the mean value'],'It captures the most information in one number.'],
svd:['A 1000×1000 matrix kept at rank 10 stores roughly how many numbers?',['~20,000','1,000,000','10','~100,000'],'k(m + n + 1) = 10 × 2001 ≈ 20,000, about 2% of the original.'],
emb:['In a good food embedding space, "pizza" is closest to…',['"pasta"','"bicycle"','"Tuesday"','"blue"'],'Similar meaning → nearby vectors.'],
deriv:['Derivative of x² at x = 5?',['10','25','5','2'],'f′(x) = 2x = 10.'],
rules:['d/dx of 4x³?',['12x²','4x²','12x³','x⁴'],'Bring down the 3: 4 × 3 x² = 12x².'],
chain:['u = 2x and y = u³. What is dy/dx at x = 1?',['24','6','12','8'],'dy/du = 3u² = 3 × 4 = 12, du/dx = 2, so 12 × 2 = 24.'],
grad:['f(w, b) = w² + b². Gradient at (3, 4)?',['[6, 8]','[3, 4]','[9, 16]','[25]'],'∂f/∂w = 2w = 6, ∂f/∂b = 2b = 8.'],
gd:['w = 2, slope = 4, learning rate 0.1. New w?',['1.6','2.4','1.2','6'],'2 − 0.1 × 4 = 1.6. Positive slope → step left.'],
act:['Sigmoid of 0 is…',['0.5','0','1','−1'],'1 / (1 + e⁰) = 1 / 2.'],
integral:['A rider drives at a steady 30 km/h for 2 hours. Area under the speed curve?',['60 km','15 km','32 km','30 km'],'A rectangle: 30 × 2 = 60 km of distance.'],
prob:['P(rain) = 0.3. What is P(no rain)?',['0.7','0.3','1.3','0'],'Complement: 1 − 0.3.'],
bayes:['A disease affects 1% of people. A test is 99% accurate for sick and healthy people. After a positive test, the chance of disease is about…',['50%','99%','1%','90%'],'Per 10,000 people: 99 true positives and 99 false positives. Half of positives are real.'],
ev:['Win 10 with probability 0.5, lose 4 with probability 0.5. Expected value?',['3','6','7','14'],'0.5 × 10 + 0.5 × (−4) = 5 − 2 = 3.'],
dist:['Counting how many orders arrive in one minute fits which distribution?',['Poisson','Uniform','Bernoulli','Categorical'],'Poisson models counts of events per time window.'],
joint:['Of 100 orders, 30 are rainy and 15 are rainy-and-late. P(late | rain)?',['0.5','0.15','0.3','0.45'],'15 / 30 = 0.5. Divide by the rainy total.'],
mle:['8 heads in 10 flips. Maximum likelihood estimate of P(heads)?',['0.8','0.5','0.2','1.0'],'For a coin, the MLE is just the observed fraction.'],
sample:['To make a Monte Carlo estimate 10× more accurate you need about…',['100× more samples','10× more samples','2× more samples','the same samples'],'Error falls like 1/√n, so 10× accuracy needs 10² samples.'],
desc:['Delivery times 20, 22, 24, 26, 200. Which better describes a typical delivery?',['Median (24)','Mean (58.4)','Maximum (200)','Range (180)'],'The single 200 drags the mean; the median ignores it.'],
scale:['Mean 50, standard deviation 10. z-score of 70?',['2','20','0.7','7'],'(70 − 50) / 10 = 2 standard deviations above average.'],
corr:['r = −0.9 means…',['strong link: one rises as the other falls','no relationship','weak positive link','one causes the other'],'Sign gives direction, size gives strength. Never causation by itself.'],
clt:['s = 10 and n = 100. Standard error of the mean?',['1','10','0.1','100'],'10 / √100 = 10 / 10 = 1.'],
ab:['An A/B test gives p = 0.003. This means…',['A gap this big would be very unlikely if there were no real effect','The new version is 99.7% likely to be better','The effect is huge','The test failed'],'p measures surprise under "no difference", not the size of the effect.'],
entropy:['Which has the highest entropy?',['A fair 4-sided die','A coin that always lands heads','A 90/10 coin','A fair coin'],'Four equal outcomes: 2 bits. Fair coin 1 bit, 90/10 0.47, certain 0.'],
ce:['A model gives the correct class probability 1.0. Cross-entropy loss?',['0','1','∞','0.5'],'−log(1) = 0. No surprise, no loss.'],
softmax:['Raising the temperature makes softmax output…',['flatter, more random','sharper, more confident','sum to more than 1','negative'],'Dividing logits by a big T shrinks the gaps between them.'],
mse:['Errors 1, 1 and 4. MSE?',['6','2','18','3'],'(1 + 1 + 16) / 3 = 6.'],
reg:['In ŷ = w·x + b trained on delivery data, w means…',['extra minutes per km','fixed prep minutes','total distance','the error'],'The slope: change in ŷ per 1 km.'],
optim:['Why train with mini-batches?',['Cheaper, faster steps with a good-enough gradient','They give the exact gradient','They remove the learning rate','They stop all overfitting'],'A random batch is a noisy but cheap estimate of the full gradient.'],
overfit:['Training error is tiny but test error is large. This is…',['Overfitting','Underfitting','A perfect model','Normal for all models'],'The model memorized noise that doesn\'t repeat in new data.'],
neuron:['w = [2, −1], x = [1, 3], b = 1. Value before the sigmoid?',['0','6','2','−1'],'2×1 + (−1)×3 + 1 = 2 − 3 + 1 = 0, so ŷ = σ(0) = 0.5.'],
backprop:['Backpropagation is mainly an application of…',['the chain rule','Bayes\' rule','the power rule only','the 68–95–99.7 rule'],'Gradients pass backward through each step by multiplying local derivatives.'],
train:['The decision boundary of a single sigmoid neuron with two inputs is…',['a straight line','a circle','any curve','a single point'],'w₁x₁ + w₂x₂ + b = 0 is the equation of a line.'],
prf:['TP = 40, FP = 10, FN = 40. Precision and recall?',['0.8 and 0.5','0.5 and 0.8','0.4 and 0.4','0.8 and 0.8'],'Precision 40/50 = 0.8; recall 40/80 = 0.5.'],
attn:['Why divide attention scores by √d_k?',['To stop scores growing so large that softmax becomes all-or-nothing','To make weights sum to 1','To speed up matrix multiplication','To remove negative numbers'],'Long vectors give big dot products; scaling keeps gradients healthy.'],
diff:['At the final step t = T of the forward diffusion process, x_t is…',['almost pure Gaussian noise','the clean image','all zeros','the text prompt'],'ᾱ_T ≈ 0, so the image part has vanished.']};
let answered={};try{answered=JSON.parse(store('mm-ans')||'{}')||{}}catch(e){answered={}}
let doneL={};try{doneL=JSON.parse(store('mm-done')||'{}')||{}}catch(e){doneL={}}
const xp=()=>Object.keys(answered).filter(k=>k.startsWith('_xp_')).length*10+(answered.__boss||0);
function order(id,n){const r=rng([...id].reduce((a,c)=>a*31+c.charCodeAt(0),7));const o=[...Array(n).keys()];for(let i=n-1;i>0;i--){const j=Math.floor(r()*(i+1));[o[i],o[j]]=[o[j],o[i]]}return o}
function renderCheck(el){const id=el.dataset.q,q=Q[id];if(!q)return;const a=answered[id];const ord=order(id,q[1].length);
 el.innerHTML=`<div class="eyebrow" style="color:var(--c)">Quick check · +10 XP</div><div class="qq">${q[0]}</div><div class="opts">${ord.map(j=>`<button type="button" class="opt ${a?(j===0?'right':(j===a.pick?'wrong':'')):''}" data-j="${j}" ${a?'disabled':''}>${q[1][j]}</button>`).join('')}</div>${a?`<div class="why ${a.pick===0?'ok':''}">${a.pick===0?(answered['_xp_'+id]?'Correct! ':'Correct. '):'Not quite. The answer is "'+q[1][0]+'". '}${q[2]}</div><button type="button" class="btn ghost" data-retry style="margin-top:8px;font-size:.78rem;padding:4px 10px">Try again</button>`:''}`}
$$('.check').forEach(el=>{renderCheck(el);el.addEventListener('click',e=>{const id=el.dataset.q;
 if(e.target.closest('[data-retry]')){delete answered[id];save();renderCheck(el);return}
 const b=e.target.closest('.opt');if(!b)return;const j=+b.dataset.j;const firstTry=!answered['_t_'+id];answered['_t_'+id]=1;
 if(j===0&&firstTry&&!answered['_xp_'+id]){answered['_xp_'+id]=1;toast('+10 XP · nice!')}
 answered[id]={pick:j};save();renderCheck(el);paint()})});
function save(){store('mm-ans',JSON.stringify(answered));store('mm-done',JSON.stringify(doneL))}

/* ================= lessons, nav, progress ================= */
const MODS=[['m0','Notation','Read math symbols, lines, logs, angles'],['m1','Linear algebra','Vectors, dot products, matrices, eigen, SVD, embeddings'],['m2','Calculus','Derivatives, chain rule, gradients, gradient descent'],['m3','Probability','Rules, Bayes, distributions, likelihood, sampling'],['m4','Statistics','Averages, spread, scaling, correlation, A/B tests'],['m5','Information','Entropy, cross-entropy, KL, softmax'],['m6','Optimization','Losses, regression, Adam, overfitting'],['m7','Math inside AI','Neurons, backprop, metrics, attention, diffusion']];
const mcol=i=>`var(--m${i})`;
$$('article.lesson').forEach(a=>{const lab=document.createElement('label');lab.className='gotit';lab.innerHTML=`<input type="checkbox" id="${uid()}" data-done="${a.dataset.l}"> I've got this`;a.appendChild(lab);
 const cb=$('input',lab);cb.checked=!!doneL[a.dataset.l];cb.addEventListener('change',()=>{doneL[a.dataset.l]=cb.checked;save();paint();if(cb.checked)toast('Lesson complete · '+Object.values(doneL).filter(Boolean).length+' / '+TOTAL)})});
const TOTAL=$$('article.lesson').length;
$$('section.mod').forEach(s=>{const box=$('[data-lessons]',s);if(!box)return;box.innerHTML=$$('article.lesson',s).map(a=>`<a href="#${a.id}" data-ll="${a.dataset.l}">${$('.l-num',a).textContent} ${a.dataset.t}</a>`).join('')});
$('#chips').innerHTML=MODS.map((m,i)=>`<a class="chip" href="#${m[0]}" style="--mc:${mcol(i)}" data-m="${m[0]}">${i}. ${m[1]}</a>`).join('')+`<a class="chip" href="#finale" style="--mc:var(--m7)" data-m="finale">Finale</a>`;
$('#path').innerHTML=MODS.map((m,i)=>{const n=$$(`#${m[0]} article.lesson`).length;return `<a href="#${m[0]}" style="--mc:${mcol(i)}"><span class="mn">Module ${i}</span><b>${m[1]}</b><small>${m[2]} · ${n} lessons</small><span class="mbar"><i data-mb="${m[0]}"></i></span></a>`}).join('');
function paint(){const d=Object.values(doneL).filter(Boolean).length;$('#doneCount').textContent=d+'/'+TOTAL;$('#xpCount').textContent=xp();$('#ringArc').setAttribute('stroke-dasharray',`${(d/TOTAL*94.2).toFixed(1)} 100`);
 MODS.forEach(m=>{const ls=$$(`#${m[0]} article.lesson`),k=ls.filter(a=>doneL[a.dataset.l]).length;const b=$(`[data-mb="${m[0]}"]`);if(b)b.style.width=(ls.length?k/ls.length*100:0)+'%'});
 $$('[data-ll]').forEach(a=>a.classList.toggle('done',!!doneL[a.dataset.ll]))}
MX.paint=paint;MX.answered=answered;MX.save=save;paint();
const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){const id=e.target.id;$$('.chip').forEach(c=>{const on=c.dataset.m===id;c.classList.toggle('active',on);if(on)c.scrollIntoView({block:'nearest',inline:'nearest'})})}}),{rootMargin:'-35% 0px -60% 0px'});
$$('section.mod').forEach(s=>io.observe(s));
const io2=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){$$('article.lesson.cur').forEach(a=>a.classList.remove('cur'));e.target.classList.add('cur')}}),{rootMargin:'-45% 0px -50% 0px'});
$$('article.lesson').forEach(a=>io2.observe(a));
const fb=$('#focusBtn');const setF=on=>{document.body.classList.toggle('focus',on);fb.setAttribute('aria-pressed',String(on));store('mm-focus',on?'1':'0')};fb.addEventListener('click',()=>setF(!document.body.classList.contains('focus')));setF(store('mm-focus')==='1');
/* formula decoder linking */
$$('article.lesson, #finale').forEach(a=>{$$('.dec [data-s]',a).forEach(s=>s.tabIndex=0);const lit=(k,on)=>$$(`[data-s="${k}"]`,a).forEach(n=>n.classList.toggle('lit',on));
 a.addEventListener('mouseover',e=>{const t=e.target.closest('[data-s]');if(t)lit(t.dataset.s,true)});a.addEventListener('mouseout',e=>{const t=e.target.closest('[data-s]');if(t)lit(t.dataset.s,false)});
 a.addEventListener('focusin',e=>{const t=e.target.closest('[data-s]');if(t)lit(t.dataset.s,true)});a.addEventListener('focusout',e=>{const t=e.target.closest('[data-s]');if(t)lit(t.dataset.s,false)})});

/* ================= MODULE 0 widgets ================= */
W.sigma=el=>{bench(el,'Try it','Σ and Π calculator',`<label class="ctl">Your list x (comma-separated)<input type="text" id="${uid()}" data-k2="l" value="12, 15, 9, 20"></label>${range('i','Pick i',1,4,1,2)}<div class="formula fx" style="text-align:left;white-space:normal" data-r></div><div class="stats" data-s></div>`);
 const run=()=>{const xs=$('[data-k2=l]',el).value.split(/[,\s]+/).filter(t=>t!=='').map(Number).filter(v=>!isNaN(v));if(!xs.length)return;const ii=$('[data-k=i]',el);ii.max=xs.length;let i=Math.min(g(el,'i'),xs.length);so(el,'i',i);
  const s=xs.reduce((a,b)=>a+b,0),p=xs.reduce((a,b)=>a*b,1);
  $('[data-r]',el).innerHTML=`Σ x<sub>i</sub> = ${xs.map((v,k)=>`<span style="${k===i-1?'background:color-mix(in srgb,var(--c) 30%,transparent);border-radius:5px;padding:0 3px':''}">${v}</span>`).join(' + ')} = <b>${+s.toFixed(4)}</b><br>Π x<sub>i</sub> = ${xs.join(' × ')} = <b>${+p.toPrecision(6)}</b>`;
  $('[data-s]',el).innerHTML=stat('n (how many)',xs.length)+stat(`x<sub>${i}</sub>`,xs[i-1])+stat('Mean = Σ / n',f2(s/xs.length),1)};el.addEventListener('input',run);run()};

W.line=el=>{bench(el,'Try it','Build the delivery-time line',`<div class="row">${range('w','Slope w (min per km)',-2,8,.1,4.5)}${range('b','Intercept b (prep minutes)',-5,30,.5,10)}${range('x','Distance x (km)',0,10,.1,4)}</div><canvas data-c></canvas><div class="stats" data-s></div><p class="tutor">Dots are 10 real past orders. Can you move w and b so the line runs through them? Watch the average error drop.</p>`);
 const c=$('[data-c]',el);const draw=()=>{const w=g(el,'w'),b=g(el,'b'),X=g(el,'x');so(el,'w',w.toFixed(1));so(el,'b',b.toFixed(1));so(el,'x',X.toFixed(1));const x=setupCanvas(c,620,300),F=frame(x,el,620,300,[0,10],[0,60],{xl:'km',yl:'minutes'});
  DATA.forEach(([a,y])=>{const yh=w*a+b;x.strokeStyle=cv(el,'--m5');x.globalAlpha=.5;x.beginPath();x.moveTo(F.X(a),F.Y(y));x.lineTo(F.X(a),F.Y(yh));x.stroke();x.globalAlpha=1;dot(x,F.X(a),F.Y(y),4.5,cv(el,'--m2'))});
  curve(x,F,t=>w*t+b,0,10,cv(el,'--c'),3);const yh=w*X+b;dot(x,F.X(X),F.Y(yh),7,cv(el,'--ink'));x.fillStyle=cv(el,'--ink');x.font='600 12px '+cv(el,'--mono');x.fillText(`ŷ = ${yh.toFixed(1)}`,F.X(X)+10,F.Y(yh)-8);
  const mae=DATA.reduce((s,[a,y])=>s+Math.abs(w*a+b-y),0)/DATA.length;$('[data-s]',el).innerHTML=stat('Formula',`${w.toFixed(1)} × ${X.toFixed(1)} + ${b.toFixed(1)}`)+stat('Predicted time',yh.toFixed(1)+' min',1)+stat('Average miss on past orders',mae.toFixed(1)+' min')};
 el.addEventListener('input',draw);draw();onTheme(draw)};

W.explog=el=>{bench(el,'Try it','Exponent and logarithm, side by side',`<div class="row">${seg('b',[[2,'base 2'],['e','base e'],[10,'base 10']],2)}${range('k','Exponent k',-3,6,.1,3)}</div><canvas data-c></canvas><div class="stats" data-s></div>`);
 let B=2;const c=$('[data-c]',el);const draw=()=>{const b=B==='e'?Math.E:+B,k=g(el,'k');so(el,'k',k.toFixed(1));const n=Math.pow(b,k),x=setupCanvas(c,620,280),F=frame(x,el,620,280,[-3,8],[-3,8],{});
  curve(x,F,t=>Math.pow(b,t),-3,8,cv(el,'--c'),3);curve(x,F,t=>t>0?Math.log(t)/Math.log(b):NaN,0.001,8,cv(el,'--m2'),3,600);curve(x,F,t=>t,-3,8,cv(el,'--muted'),1,10,[4,4]);
  if(n<8.5){dot(x,F.X(k),F.Y(n),6,cv(el,'--c'));dot(x,F.X(n),F.Y(k),6,cv(el,'--m2'))}
  x.font='600 12px '+cv(el,'--mono');x.fillStyle=cv(el,'--c');x.fillText(`y = ${B}^x`,F.X(1.2),F.Y(Math.min(7.5,Math.pow(b,1.9))));x.fillStyle=cv(el,'--m2');x.fillText(`y = log_${B}(x)`,F.X(5.2),F.Y(Math.log(5.2)/Math.log(b))+18);
  $('[data-s]',el).innerHTML=stat(`${B}<sup>${k.toFixed(1)}</sup>`,+n.toPrecision(5),1)+stat(`log<sub>${B}</sub>(${+n.toPrecision(5)})`,k.toFixed(1))+stat('Paper 0.1 mm folded k times',k>=0?(0.1*Math.pow(2,k)).toFixed(2)+' mm':'—')+stat('Fold 42 times',`${fmt(0.1*Math.pow(2,42)/1e6)} km`)};
 bindSeg(el,'b',v=>{B=v;draw()});el.addEventListener('input',draw);draw();onTheme(draw)};
W.trig=el=>{bench(el,'Try it','Unit circle: cos and sin',`${range('a','Angle θ (degrees)',0,360,1,60)}<div class="row" style="align-items:flex-start"><canvas data-c style="flex:1;min-width:240px"></canvas><div class="stats" data-s style="flex-direction:column;flex:1;min-width:200px"></div></div>`);
 const c=$('[data-c]',el);const draw=()=>{const a=g(el,'a');so(el,'a',a+'°');const r=a*Math.PI/180,x=setupCanvas(c,320,320),cx=160,cy=160,R=120;
  x.strokeStyle=cv(el,'--line');x.lineWidth=1;x.beginPath();x.arc(cx,cy,R,0,7);x.moveTo(20,cy);x.lineTo(300,cy);x.moveTo(cx,20);x.lineTo(cx,300);x.stroke();
  const px=cx+R*Math.cos(r),py=cy-R*Math.sin(r);arrow(x,cx,cy,cx+R,cy,cv(el,'--muted'),2);arrow(x,cx,cy,px,py,cv(el,'--c'),3);
  x.lineWidth=4;x.strokeStyle=cv(el,'--m1');x.beginPath();x.moveTo(cx,cy+3);x.lineTo(px,cy+3);x.stroke();x.strokeStyle=cv(el,'--m2');x.beginPath();x.moveTo(px,cy);x.lineTo(px,py);x.stroke();
  x.strokeStyle=cv(el,'--ink');x.lineWidth=1.5;x.beginPath();x.arc(cx,cy,26,0,-r,true);x.stroke();
  x.font='600 12px '+cv(el,'--mono');x.fillStyle=cv(el,'--m1');x.fillText('cos',(cx+px)/2-12,cy+20);x.fillStyle=cv(el,'--m2');x.fillText('sin',px+6,(cy+py)/2);
  const cs=Math.cos(r);$('[data-s]',el).innerHTML=stat('cos θ (horizontal)',f2(cs,3),1)+stat('sin θ (vertical)',f2(Math.sin(r),3))+stat('radians',f2(r,3))+stat('Agreement with the grey arrow',cs>.95?'same direction':cs>.3?'mostly agree':cs>-.3?'unrelated':cs>-.95?'mostly opposite':'opposite')};
 el.addEventListener('input',draw);draw();onTheme(draw)};

/* ================= MODULE 1 widgets ================= */
W.vectors=el=>{bench(el,'Playground','Drag the arrow tips',`<div class="row">${range('k','Scale a by k',-2,3,.1,1)}</div><canvas data-c style="cursor:grab"></canvas><div class="stats" data-s></div><p class="tutor">Orange = a, blue = b, dashed green = a + b. Drag either tip.</p>`);
 let A=[3,1],B=[1,3];const c=$('[data-c]',el),Wd=560,H=400;let drag=null;
 const draw=()=>{const k=g(el,'k');so(el,'k',k.toFixed(1));const x=setupCanvas(c,Wd,H),F=frame(x,el,Wd,H,[-7,7],[-5,5],{xstep:1,ystep:1,pad:{l:24,r:10,t:10,b:20}});
  const ka=[A[0]*k,A[1]*k],S=[ka[0]+B[0],ka[1]+B[1]];x.setLineDash([5,5]);x.strokeStyle=cv(el,'--muted');x.lineWidth=1;x.beginPath();x.moveTo(F.X(ka[0]),F.Y(ka[1]));x.lineTo(F.X(S[0]),F.Y(S[1]));x.lineTo(F.X(B[0]),F.Y(B[1]));x.stroke();x.setLineDash([]);
  arrow(x,F.X(0),F.Y(0),F.X(S[0]),F.Y(S[1]),cv(el,'--m4'),2.5);arrow(x,F.X(0),F.Y(0),F.X(ka[0]),F.Y(ka[1]),cv(el,'--m2'),3.5);arrow(x,F.X(0),F.Y(0),F.X(B[0]),F.Y(B[1]),cv(el,'--m1'),3.5);
  dot(x,F.X(A[0]),F.Y(A[1]),8,cv(el,'--m2'),1);dot(x,F.X(B[0]),F.Y(B[1]),8,cv(el,'--m1'),1);
  const na=Math.hypot(...ka),nb=Math.hypot(...B),d=ka[0]*B[0]+ka[1]*B[1],cs=na&&nb?d/(na*nb):0;
  $('[data-s]',el).innerHTML=stat('k·a',`[${f2(ka[0],1)}, ${f2(ka[1],1)}]`)+stat('b',`[${f2(B[0],1)}, ${f2(B[1],1)}]`)+stat('a + b',`[${f2(S[0],1)}, ${f2(S[1],1)}]`)+stat('‖a‖ length',f2(na),1)+stat('‖b‖ length',f2(nb))+stat('Distance L2 / L1',`${f2(Math.hypot(ka[0]-B[0],ka[1]-B[1]))} / ${f2(Math.abs(ka[0]-B[0])+Math.abs(ka[1]-B[1]))}`)+stat('a · b',f2(d))+stat('cos θ',f2(cs,3))+stat('angle θ',f2(Math.acos(Math.max(-1,Math.min(1,cs)))*180/Math.PI,0)+'°')};
 ptr(c,Wd,H,(p,t)=>{const fx=v=>-7+(v-24)/(Wd-34)*14,fy=v=>-5+(H-20-v)/(H-30)*10;const P=[Math.round(fx(p.x)*2)/2,Math.round(fy(p.y)*2)/2];const k=g(el,'k');
  if(t==='down'){const da=Math.hypot(P[0]-A[0]*k,P[1]-A[1]*k),db=Math.hypot(P[0]-B[0],P[1]-B[1]);drag=da<db?'a':'b'}if(drag==='a'&&k){A=[P[0]/k,P[1]/k]}else if(drag==='b')B=P;draw()});
 el.addEventListener('input',draw);draw();onTheme(draw)};

const DISH=[['Paneer tikka',[5,0,2]],['Gulab jamun',[0,5,0]],['Quinoa salad',[1,1,5]],['Chilli noodles',[5,1,1]],['Fruit bowl',[0,3,5]],['Butter chicken',[3,1,1]],['Masala oats',[2,0,4]],['Chocolate cake',[0,5,1]]];
W.recommend=el=>{bench(el,'TiffinBox recommender','Rank dishes by cosine similarity to your taste',`<div class="row">${range('s','Your love of spicy',0,5,1,5)}${range('w','sweet',0,5,1,1)}${range('h','healthy',0,5,1,3)}</div><div class="bars" data-b></div><div class="fx" style="text-align:left;white-space:normal;font-size:.9rem" data-r></div>`);
 const run=()=>{const u=[g(el,'s'),g(el,'w'),g(el,'h')];['s','w','h'].forEach((k,i)=>so(el,k,u[i]));const nu=Math.hypot(...u);
  const rs=DISH.map(([n,v])=>{const d=u[0]*v[0]+u[1]*v[1]+u[2]*v[2],nv=Math.hypot(...v);return{n,v,d,c:nu&&nv?d/(nu*nv):0,nv}}).sort((a,b)=>b.c-a.c);
  $('[data-b]',el).innerHTML=rs.map((r,i)=>`<div class="bar ${i?'':'alt'}" style="grid-template-columns:130px 1fr 62px"><span>${r.n}</span><span class="tr"><i style="width:${Math.max(0,r.c)*100}%"></i></span><span>${f2(r.c,3)}</span></div>`).join('');
  const t=rs[0];$('[data-r]',el).innerHTML=nu?`Top pick <b>${t.n}</b> ${JSON.stringify(t.v)}: dot = ${u.map((a,i)=>`${a}×${t.v[i]}`).join(' + ')} = ${t.d}; &nbsp; ‖you‖ = ${f2(nu)}, ‖dish‖ = ${f2(t.nv)}; &nbsp; cos = ${t.d} / (${f2(nu)} × ${f2(t.nv)}) = <b>${f2(t.c,3)}</b>`:'Move a slider: an all-zero taste has no direction.'};
 el.addEventListener('input',run);run()};

W.matmul=el=>{bench(el,'Step through','Bill = quantities × price table',`<div class="row"><button class="btn" type="button" data-a="next">Next cell</button><button class="btn ghost" type="button" data-a="all">Fill all</button><button class="btn ghost" type="button" data-a="reset">Reset</button></div><div style="overflow-x:auto"><div data-m style="display:flex;gap:14px;align-items:center;flex-wrap:nowrap;font-family:var(--mono);min-width:max-content"></div></div><div class="tutor" data-r></div>`);
 const A=[[2,1,0],[1,3,2]],B=[[10,120],[60,200],[40,150]],rn=['Asha','Ben'],cn=['roti','dal','lassi'],on=['cost','calories'];let filled=[],cur=-1;
 const C=A.map(r=>B[0].map((_,j)=>r.reduce((s,v,k)=>s+v*B[k][j],0)));
 const m=(M,cls,lab,rl,cl)=>`<div><div class="eyebrow" style="text-align:center">${lab}</div><div style="display:grid;grid-template-columns:auto auto;gap:4px;align-items:center">${cl?`<span></span><div style="display:grid;grid-template-columns:repeat(${M[0].length},minmax(42px,auto));gap:4px;font-size:.7rem;color:var(--muted);text-align:center;padding:0 10px">${cl.map(c=>`<span>${c}</span>`).join('')}</div>`:''}<div style="display:grid;gap:4px;font-size:.7rem;color:var(--muted)">${rl?rl.map(r=>`<span style="height:28px;line-height:28px">${r}</span>`).join(''):''}</div><div class="mat" style="grid-template-columns:repeat(${M[0].length},minmax(42px,auto))">${M.map((r,i)=>r.map((v,j)=>`<span class="${cls(i,j)}">${v}</span>`).join('')).join('')}</div></div></div>`;
 const render=()=>{const ci=cur>=0?Math.floor(cur/2):-1,cj=cur>=0?cur%2:-1;
  $('[data-m]',el).innerHTML=m(A,(i,j)=>i===ci?'hr':'','A: quantities (2×3)',rn,cn)+'<span style="font-size:1.4rem">×</span>'+m(B,(i,j)=>j===cj?'hc':'','B: per item (3×2)',cn,on)+'<span style="font-size:1.4rem">=</span>'+m(C.map((r,i)=>r.map((v,j)=>filled.includes(i*2+j)?v:'?')),(i,j)=>i===ci&&j===cj?'ho':'','A·B (2×2)',rn,on);
  $('[data-r]',el).innerHTML=cur<0?'Press "Next cell". Each answer is one row of A dotted with one column of B.':`${rn[ci]}'s ${on[cj]} = ${A[ci].map((v,k)=>`${v} × ${B[k][cj]}`).join(' + ')} = <b>${C[ci][cj]}</b>`};
 el.addEventListener('click',e=>{const a=e.target.closest('[data-a]');if(!a)return;if(a.dataset.a==='next'){cur=(cur+1)%4;if(!filled.includes(cur))filled.push(cur)}else if(a.dataset.a==='all'){filled=[0,1,2,3];cur=3}else{filled=[];cur=-1}render()});render()};

W.transform=el=>{bench(el,'Playground','A matrix moving the plane',`${seg('p',[['s','Stretch'],['r','Rotate 45°'],['h','Shear'],['f','Flip'],['z','Squash (det 0)'],['m','Mix']],'m')}<div class="row">${range('a','a',-2,2,.1,1.5)}${range('b','b',-2,2,.1,.5)}${range('c','c',-2,2,.1,.5)}${range('d','d',-2,2,.1,1)}</div><canvas data-c></canvas><div class="stats" data-s></div><p class="tutor">The shaded shape is where the unit square lands; its area = |det|. Gold dashed lines are eigenvector directions: arrows on them only stretch.</p>`);
 const P={s:[2,0,0,1.5],r:[.7,-.7,.7,.7],h:[1,1,0,1],f:[-1,0,0,1],z:[1,2,.5,1],m:[1.5,.5,.5,1]};const c=$('[data-c]',el);
 const draw=()=>{const [a,b,cc,d]=['a','b','c','d'].map(k=>g(el,k));['a','b','c','d'].forEach(k=>so(el,k,g(el,k).toFixed(1)));const x=setupCanvas(c,560,400),F=frame(x,el,560,400,[-4.5,4.5],[-3.2,3.2],{xstep:1,ystep:1,pad:{l:24,r:10,t:10,b:20}});
  const T=(u,v)=>[a*u+b*v,cc*u+d*v];x.strokeStyle=cv(el,'--c');x.globalAlpha=.35;x.lineWidth=1;for(let i=-4;i<=4;i++){let p=T(i,-4),q=T(i,4);x.beginPath();x.moveTo(F.X(p[0]),F.Y(p[1]));x.lineTo(F.X(q[0]),F.Y(q[1]));x.stroke();p=T(-4,i);q=T(4,i);x.beginPath();x.moveTo(F.X(p[0]),F.Y(p[1]));x.lineTo(F.X(q[0]),F.Y(q[1]));x.stroke()}x.globalAlpha=1;
  const sq=[[0,0],[1,0],[1,1],[0,1]].map(([u,v])=>T(u,v));x.fillStyle=cv(el,'--c');x.globalAlpha=.25;x.beginPath();sq.forEach((p,i)=>i?x.lineTo(F.X(p[0]),F.Y(p[1])):x.moveTo(F.X(p[0]),F.Y(p[1])));x.fill();x.globalAlpha=1;
  const det=a*d-b*cc,tr=a+d,disc=tr*tr/4-det;let eig='complex (it rotates: no real eigenvectors)';
  if(disc>=-1e-9){const s=Math.sqrt(Math.max(0,disc)),ls=[tr/2+s,tr/2-s];const vs=ls.map(l=>Math.abs(b)>1e-6?[b,l-a]:Math.abs(cc)>1e-6?[l-d,cc]:(Math.abs(l-a)<1e-6?[1,0]:[0,1]));
   x.setLineDash([7,5]);x.strokeStyle=cv(el,'--m7');x.lineWidth=2;vs.forEach(v=>{const n=Math.hypot(...v)||1,u=[v[0]/n*6,v[1]/n*6];x.beginPath();x.moveTo(F.X(-u[0]),F.Y(-u[1]));x.lineTo(F.X(u[0]),F.Y(u[1]));x.stroke()});x.setLineDash([]);
   eig=`λ₁ = ${f2(ls[0])}, λ₂ = ${f2(ls[1])}`}
  const i1=T(1,0),j1=T(0,1);arrow(x,F.X(0),F.Y(0),F.X(i1[0]),F.Y(i1[1]),cv(el,'--m2'),3);arrow(x,F.X(0),F.Y(0),F.X(j1[0]),F.Y(j1[1]),cv(el,'--m1'),3);
  $('[data-s]',el).innerHTML=stat('Matrix',`[[${f2(a,1)}, ${f2(b,1)}], [${f2(cc,1)}, ${f2(d,1)}]]`)+stat('det = ad − bc',f2(det),1)+stat('Area change',Math.abs(det)<1e-6?'flattened':f2(Math.abs(det))+'×'+(det<0?' (flipped)':''))+stat('Eigenvalues',eig)};
 bindSeg(el,'p',v=>{P[v].forEach((n,i)=>sv(el,'abcd'[i],n));draw()});el.addEventListener('input',e=>{if(e.target.type==='range')setSeg(el,'p','');draw()});draw();onTheme(draw)};

W.pca=el=>{bench(el,'Playground','Find the direction of biggest spread',`<div class="row">${range('t','Line angle',0,179,1,20)}<button class="btn" type="button" data-a="snap">Snap to PC1</button></div><canvas data-c></canvas><div class="stats" data-s></div>`);
 const r=rng(9),pts=[];for(let i=0;i<120;i++){const u=gauss(r)*1.6,v=gauss(r)*.45;pts.push([u*Math.cos(.6)-v*Math.sin(.6),u*Math.sin(.6)+v*Math.cos(.6)])}
 const mx=pts.reduce((s,p)=>s+p[0],0)/pts.length,my=pts.reduce((s,p)=>s+p[1],0)/pts.length;let sxx=0,syy=0,sxy=0;pts.forEach(([a,b])=>{sxx+=(a-mx)**2;syy+=(b-my)**2;sxy+=(a-mx)*(b-my)});const n=pts.length;sxx/=n;syy/=n;sxy/=n;const tot=sxx+syy;
 const best=(Math.atan2(2*sxy,sxx-syy)/2*180/Math.PI+180)%180;const c=$('[data-c]',el);
 const draw=()=>{const t=g(el,'t');so(el,'t',t+'°');const th=t*Math.PI/180,u=[Math.cos(th),Math.sin(th)],x=setupCanvas(c,560,360),F=frame(x,el,560,360,[-5,5],[-3.3,3.3],{pad:{l:24,r:10,t:10,b:20},xl:'order value',yl:'items'});
  x.strokeStyle=cv(el,'--c');x.lineWidth=2.5;x.beginPath();x.moveTo(F.X(mx-u[0]*6),F.Y(my-u[1]*6));x.lineTo(F.X(mx+u[0]*6),F.Y(my+u[1]*6));x.stroke();let vr=0;
  pts.forEach(([a,b])=>{const s=(a-mx)*u[0]+(b-my)*u[1];vr+=s*s;const pa=mx+s*u[0],pb=my+s*u[1];x.strokeStyle=cv(el,'--muted');x.globalAlpha=.35;x.lineWidth=1;x.beginPath();x.moveTo(F.X(a),F.Y(b));x.lineTo(F.X(pa),F.Y(pb));x.stroke();x.globalAlpha=1;dot(x,F.X(a),F.Y(b),3.2,cv(el,'--m2'));dot(x,F.X(pa),F.Y(pb),2.2,cv(el,'--c'))});vr/=n;
  $('[data-s]',el).innerHTML=stat('Variance along your line',f2(vr))+stat('Share of total kept',(vr/tot*100).toFixed(1)+'%',1)+stat('Best angle (PC1)',best.toFixed(0)+'°')};
 el.addEventListener('click',e=>{if(e.target.closest('[data-a=snap]')){sv(el,'t',Math.round(best));draw()}});el.addEventListener('input',draw);draw();onTheme(draw)};

W.svd=el=>{bench(el,'Playground','Compress a picture with SVD',`${range('k','Keep top k layers (rank)',1,32,1,4)}<div class="row" style="align-items:flex-start"><div style="flex:1;min-width:150px"><div class="eyebrow">Original (64×64)</div><canvas data-orig></canvas></div><div style="flex:1;min-width:150px"><div class="eyebrow">Rank-k copy</div><canvas data-rk></canvas></div><div style="flex:1.4;min-width:200px"><div class="eyebrow">Importance σ of each layer</div><canvas data-sv></canvas></div></div><div class="stats" data-s></div>`);
 const N=64,cv0=document.createElement('canvas');cv0.width=cv0.height=N;const q=cv0.getContext('2d');q.fillStyle='#E9E4DA';q.fillRect(0,0,N,N);q.fillStyle='#2E5E8C';q.fillRect(0,40,N,24);q.fillStyle='#F4F1EC';q.beginPath();q.ellipse(32,40,24,9,0,0,7);q.fill();q.fillStyle='#C7782A';q.beginPath();q.ellipse(32,37,18,6,0,0,7);q.fill();q.strokeStyle='#5B3A1E';q.lineWidth=2;q.beginPath();q.moveTo(46,10);q.lineTo(30,34);q.moveTo(52,12);q.lineTo(36,35);q.stroke();q.strokeStyle='#999';q.lineWidth=1.5;for(let i=0;i<3;i++){q.beginPath();q.moveTo(22+i*8,28);q.bezierCurveTo(18+i*8,20,26+i*8,16,22+i*8,8);q.stroke()}q.fillStyle='#444';q.font='bold 10px sans-serif';q.fillText('TB',4,12);
 const px=q.getImageData(0,0,N,N).data,M=[];for(let i=0;i<N;i++){M.push(new Float64Array(N));for(let j=0;j<N;j++){const o=(i*N+j)*4;M[i][j]=(px[o]*.3+px[o+1]*.59+px[o+2]*.11)/255}}
 const R=M.map(r=>Float64Array.from(r)),comps=[],rr=rng(4);
 for(let c=0;c<32;c++){let v=new Float64Array(N).map(()=>rr()-.5),u=new Float64Array(N),s=0;for(let it=0;it<40;it++){for(let i=0;i<N;i++){let t=0;for(let j=0;j<N;j++)t+=R[i][j]*v[j];u[i]=t}s=Math.hypot(...u)||1e-12;u=u.map(z=>z/s);for(let j=0;j<N;j++){let t=0;for(let i=0;i<N;i++)t+=R[i][j]*u[i];v[j]=t}const nv=Math.hypot(...v)||1e-12;v=v.map(z=>z/nv)}
  for(let i=0;i<N;i++){let t=0;for(let j=0;j<N;j++)t+=R[i][j]*v[j];u[i]=t}s=Math.hypot(...u)||1e-12;u=u.map(z=>z/s);comps.push({s,u:Float64Array.from(u),v:Float64Array.from(v)});for(let i=0;i<N;i++)for(let j=0;j<N;j++)R[i][j]-=s*u[i]*v[j]}
 let totE=0;M.forEach(r=>r.forEach(z=>totE+=z*z));
 const show=(cnv,img)=>{const S=192,x=setupCanvas(cnv,S,S),id=new ImageData(N,N);for(let i=0;i<N;i++)for(let j=0;j<N;j++){const o=(i*N+j)*4,val=Math.max(0,Math.min(255,img[i][j]*255));id.data[o]=id.data[o+1]=id.data[o+2]=val;id.data[o+3]=255}const t=document.createElement('canvas');t.width=t.height=N;t.getContext('2d').putImageData(id,0,0);x.imageSmoothingEnabled=false;x.drawImage(t,0,0,S,S)};
 show($('[data-orig]',el),M);
 const draw=()=>{const k=g(el,'k');so(el,'k',k);const img=[...Array(N)].map(()=>new Float64Array(N));let e=0;for(let c=0;c<k;c++){const{s,u,v}=comps[c];e+=s*s;for(let i=0;i<N;i++)for(let j=0;j<N;j++)img[i][j]+=s*u[i]*v[j]}show($('[data-rk]',el),img);
  const x=setupCanvas($('[data-sv]',el),300,192),F=frame(x,el,300,192,[0,33],[0,comps[0].s*1.05],{pad:{l:34,r:6,t:8,b:22},xstep:8});comps.forEach((cp,i)=>{x.fillStyle=i<k?cv(el,'--c'):cv(el,'--line');x.fillRect(F.X(i+.6),F.Y(cp.s),Math.max(2,F.X(1)-F.X(0)-2),F.Y(0)-F.Y(cp.s))});
  $('[data-s]',el).innerHTML=stat('Numbers stored',`${fmt(k*(N+N+1))} vs ${fmt(N*N)}`,1)+stat('Size',(k*(N+N+1)/(N*N)*100).toFixed(0)+'% of original')+stat('Picture energy kept',(e/totE*100).toFixed(1)+'%')};
 el.addEventListener('input',draw);draw();onTheme(draw)};

const EMB=[['ice cream',[-3.6,2.8],'d'],['kulfi',[-3.1,3.4],'d'],['chocolate cake',[-3.9,2.1],'d'],['gulab jamun',[-2.6,2.6],'d'],['vindaloo',[3.4,2.6],'s'],['chilli noodles',[3.8,1.8],'s'],['pani puri',[2.6,3.0],'s'],['quinoa salad',[2.8,-2.6],'h'],['fruit bowl',[0.4,-3.0],'h'],['sprouts chaat',[3.3,-1.8],'h'],['masala dosa',[-.4,.3],'b'],['poha',[-1.2,-.6],'b'],['idli',[-.8,-1.2],'b'],['mac and cheese',[-2.2,-1.8],'c'],['pizza',[-2.6,-1.2],'c'],['pasta',[-2.1,-.8],'c']];
const QRY=[['something sweet and cold',[-3.3,3.0]],['spicy street food',[3.1,2.6]],['light and healthy',[2.2,-2.6]],['cheesy comfort food',[-2.3,-1.5]]];
W.embmap=el=>{bench(el,'Explore','A 2D food embedding map · click two dishes, or search',`<div class="row">${seg('q',QRY.map((q,i)=>[i,q[0]]),'')}</div><canvas data-c style="cursor:pointer"></canvas><div class="stats" data-s></div>`);
 const c=$('[data-c]',el),Wd=600,H=380;let sel=[],qi=-1;const cols={d:'--m5',s:'--m2',h:'--m4',b:'--m7',c:'--m1'};
 const draw=()=>{const x=setupCanvas(c,Wd,H),F=frame(x,el,Wd,H,[-5,5],[-4,4],{pad:{l:20,r:10,t:10,b:18},xstep:1,ystep:1,xfmt:()=>'',yfmt:()=>''});x.font='12px '+cv(el,'--mono');
  let near=[];if(qi>=0){const q=QRY[qi][1];near=EMB.map((e,i)=>({i,d:Math.hypot(e[1][0]-q[0],e[1][1]-q[1])})).sort((a,b)=>a.d-b.d).slice(0,3).map(o=>o.i);x.strokeStyle=cv(el,'--ink');near.forEach(i=>{x.beginPath();x.moveTo(F.X(q[0]),F.Y(q[1]));x.lineTo(F.X(EMB[i][1][0]),F.Y(EMB[i][1][1]));x.stroke()});x.fillStyle=cv(el,'--ink');x.fillText('★ query',F.X(q[0])-6,F.Y(q[1])+4)}
  if(sel.length===2){const[a,b]=sel.map(i=>EMB[i][1]);x.strokeStyle=cv(el,'--c');x.lineWidth=2.5;x.beginPath();x.moveTo(F.X(a[0]),F.Y(a[1]));x.lineTo(F.X(b[0]),F.Y(b[1]));x.stroke()}
  EMB.forEach((e,i)=>{const on=sel.includes(i)||near.includes(i);dot(x,F.X(e[1][0]),F.Y(e[1][1]),on?8:6,cv(el,cols[e[2]]));x.fillStyle=cv(el,'--ink');x.globalAlpha=on?1:.75;x.fillText(e[0],F.X(e[1][0])+9,F.Y(e[1][1])+4);x.globalAlpha=1});
  let s='';if(sel.length===2){const[a,b]=sel.map(i=>EMB[i][1]),d=Math.hypot(a[0]-b[0],a[1]-b[1]),cs=(a[0]*b[0]+a[1]*b[1])/(Math.hypot(...a)*Math.hypot(...b));s=stat('Pair',`${EMB[sel[0]][0]} ↔ ${EMB[sel[1]][0]}`)+stat('Distance',f2(d),1)+stat('Cosine similarity',f2(cs,3))}
  else s=stat('Tip','Click two dishes to compare them');if(qi>=0)s+=stat(`Nearest to "${QRY[qi][0]}"`,near.map(i=>EMB[i][0]).join(', '),1);$('[data-s]',el).innerHTML=s};
 c.addEventListener('click',e=>{const b=c.getBoundingClientRect(),px=(e.clientX-b.left)/b.width*Wd,py=(e.clientY-b.top)/b.height*H;const X=v=>20+(v+5)/10*(Wd-30),Y=v=>H-18-(v+4)/8*(H-28);let bi=-1,bd=30;EMB.forEach((m,i)=>{const d=Math.hypot(X(m[1][0])-px,Y(m[1][1])-py);if(d<bd){bd=d;bi=i}});if(bi<0)return;sel=sel.length>=2?[bi]:[...sel,bi];draw()});
 bindSeg(el,'q',v=>{qi=+v;draw()});draw();onTheme(draw)};

/* ================= MODULE 2 widgets ================= */
const FN={sq:['x²',x=>x*x,x=>2*x,[-3,3],[-1,9]],cu:['x³ − 3x',x=>x*x*x-3*x,x=>3*x*x-3,[-2.5,2.5],[-6,6]],sin:['sin x',Math.sin,Math.cos,[-4,4],[-1.5,1.5]],sig:['sigmoid',sig,x=>sig(x)*(1-sig(x)),[-6,6],[-.2,1.2]]};
W.deriv=el=>{bench(el,'Zoom in','Secant → tangent as h shrinks',`<div class="row">${seg('f',Object.entries(FN).map(([k,v])=>[k,v[0]]),'sq')}</div><div class="row">${range('x','Point x',-3,3,.05,1.5)}${range('h','Step h (log scale)',-3,0.3,.05,0)}</div><canvas data-c></canvas><div class="stats" data-s></div><p class="tutor">Orange = the secant through x and x + h. Make h tiny and it lies on top of the tangent (the derivative).</p>`);
 let K='sq';const c=$('[data-c]',el);const draw=()=>{const[nm,f,df,xr,yr]=FN[K];const xi=$('[data-k=x]',el);xi.min=xr[0];xi.max=xr[1];const X0=Math.max(xr[0],Math.min(xr[1],g(el,'x'))),h=Math.pow(10,g(el,'h'));so(el,'x',X0.toFixed(2));so(el,'h',h<.01?h.toExponential(1):h.toFixed(3));
  const x=setupCanvas(c,600,320),F=frame(x,el,600,320,xr,yr,{});curve(x,F,f,xr[0],xr[1],cv(el,'--ink'),2.5);const y0=f(X0),sec=(f(X0+h)-y0)/h,tan=df(X0);
  curve(x,F,t=>y0+tan*(t-X0),xr[0],xr[1],cv(el,'--c'),2.5,2);curve(x,F,t=>y0+sec*(t-X0),xr[0],xr[1],cv(el,'--m2'),2,2,[6,4]);dot(x,F.X(X0),F.Y(y0),6,cv(el,'--c'));dot(x,F.X(X0+h),F.Y(f(X0+h)),5,cv(el,'--m2'));
  $('[data-s]',el).innerHTML=stat('f(x)',f2(y0,3))+stat('Secant slope (f(x+h) − f(x)) / h',f2(sec,4))+stat(`True derivative f′(x)`,f2(tan,4),1)+stat('Gap',f2(Math.abs(sec-tan),4))};
 bindSeg(el,'f',v=>{K=v;sv(el,'x',0.5);draw()});el.addEventListener('input',draw);draw();onTheme(draw)};

W.drill=el=>{bench(el,'Practice','Derivative drill · unlimited problems',`<div class="fx" data-p style="font-size:1.15rem"></div><div class="row"><label class="ctl" style="max-width:220px">Your answer<input type="number" step="any" id="${uid()}" data-k="a"></label><button class="btn" type="button" data-a="chk">Check</button><button class="btn ghost" type="button" data-a="new">New problem</button><span class="note" data-sc></span></div><div data-r></div>`);
 let P,score=0,tries=0;const r=rng(Date.now()%100000);const sup=n=>String(n).split('').map(d=>'⁰¹²³⁴⁵⁶⁷⁸⁹'[d]).join('');
 const make=()=>{const a=1+Math.floor(r()*5),n=2+Math.floor(r()*3),b=Math.floor(r()*7)-3,c=Math.floor(r()*9),x0=1+Math.floor(r()*3);P={a,n,b,c,x0,ans:a*n*Math.pow(x0,n-1)+b};
  $('[data-p]',el).innerHTML=`f(x) = ${a===1?'':a}x${sup(n)} ${b>=0?'+':'−'} ${Math.abs(b)}x + ${c} &nbsp;&nbsp; → &nbsp; f′(${x0}) = ?`;$('[data-r]',el).innerHTML='';sv(el,'a','')};
 el.addEventListener('click',e=>{const a=e.target.closest('[data-a]');if(!a)return;if(a.dataset.a==='new'){make();return}const v=g(el,'a');if(isNaN(v))return;tries++;const ok=Math.abs(v-P.ans)<1e-6;if(ok)score++;
  $('[data-sc]',el).textContent=`Score ${score} / ${tries}`;$('[data-r]',el).innerHTML=`<div class="tutor">${ok?'Correct!':'Not quite.'} f′(x) = ${P.a*P.n}x${sup(P.n-1)} ${P.b>=0?'+':'−'} ${Math.abs(P.b)} (power rule on each term; the constant ${P.c} vanishes). At x = ${P.x0}: ${P.a*P.n} × ${P.x0}${sup(P.n-1)} ${P.b>=0?'+':'−'} ${Math.abs(P.b)} = <b>${P.ans}</b></div>`;if(ok)setTimeout(make,1600)});make()};

const INNER={lin:['u = 3x + 1',x=>3*x+1,()=>3],sq:['u = x²',x=>x*x,x=>2*x]};const OUTER={sq:['y = u²',u=>u*u,u=>2*u],exp:['y = eᵘ',u=>Math.exp(u),u=>Math.exp(u)],sig:['y = σ(u)',sig,u=>sig(u)*(1-sig(u))]};
W.chain=el=>{bench(el,'Try it','Chain rule calculator',`<div class="row">${seg('i',Object.entries(INNER).map(([k,v])=>[k,v[0]]),'lin')}${seg('o',Object.entries(OUTER).map(([k,v])=>[k,v[0]]),'sq')}</div>${range('x','x',-2,2,.1,2)}<div data-r></div><div class="stats" data-s></div>`);
 let I='lin',O='sq';const run=()=>{const X=g(el,'x');so(el,'x',X.toFixed(1));const[iN,ifn,idf]=INNER[I],[oN,ofn,odf]=OUTER[O];const u=ifn(X),y=ofn(u),a=odf(u),b=idf(X),d=a*b,dx=.01,act=ofn(ifn(X+dx))-y;
  $('[data-r]',el).innerHTML=`<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;font-family:var(--mono);font-size:.9rem"><span class="stat" style="flex:none">x = ${f2(X,2)}</span>→<span class="stat" style="flex:none">${iN}<br>u = ${f2(u,3)}</span>→<span class="stat" style="flex:none">${oN}<br>y = ${f2(y,3)}</span></div><div class="fx" style="margin-top:10px">dy/dx = <span style="color:var(--m2)">dy/du (${f2(a,3)})</span> × <span style="color:var(--m1)">du/dx (${f2(b,3)})</span> = <b>${f2(d,3)}</b></div>`;
  $('[data-s]',el).innerHTML=stat('Nudge x by 0.01: predicted Δy',f2(d*dx,4))+stat('Actual Δy',f2(act,4),1)};
 bindSeg(el,'i',v=>{I=v;run()});bindSeg(el,'o',v=>{O=v;run()});el.addEventListener('input',run);run()};

W.gradfield=el=>{bench(el,'Explore','Click anywhere on the loss map',`<canvas data-c style="cursor:crosshair"></canvas><div class="stats" data-s></div><p class="tutor">f(w, b) = (w − 1)² + 3(b + 0.5)². Dark = low loss. The orange arrow is the gradient (uphill); the green arrow is where gradient descent steps (downhill).</p>`);
 const c=$('[data-c]',el),Wd=560,H=360;let P=[-2,1.5];const f=(w,b)=>(w-1)**2+3*(b+.5)**2;
 const draw=()=>{const x=setupCanvas(c,Wd,H),F=frame(x,el,Wd,H,[-4,4],[-3,2.5],{pad:{l:30,r:10,t:10,b:22},xl:'w',yl:'b'});const C=rgbOf(cv(el,'--c')),B0=rgbOf(cv(el,'--surface2'));
  for(let i=0;i<Wd;i+=4)for(let j=0;j<H;j+=4){const v=f(F.iX(i),F.iY(j)),t=Math.min(1,Math.sqrt(v)/5.5);const band=Math.floor(Math.sqrt(v)*2)%2?0.06:0;x.fillStyle=`rgb(${C.map((m,k)=>Math.round(m+(B0[k]-m)*Math.min(1,t+band))).join(',')})`;x.fillRect(i,j,4,4)}
  frame(x,el,Wd,H,[-4,4],[-3,2.5],{pad:{l:30,r:10,t:10,b:22}});const gw=2*(P[0]-1),gb=6*(P[1]+.5),s=.12;
  arrow(x,F.X(P[0]),F.Y(P[1]),F.X(P[0]+gw*s),F.Y(P[1]+gb*s),cv(el,'--m2'),3);arrow(x,F.X(P[0]),F.Y(P[1]),F.X(P[0]-gw*s),F.Y(P[1]-gb*s),cv(el,'--m4'),3);dot(x,F.X(P[0]),F.Y(P[1]),6,cv(el,'--ink'));dot(x,F.X(1),F.Y(-.5),5,cv(el,'--m7'));
  $('[data-s]',el).innerHTML=stat('Point (w, b)',`(${f2(P[0])}, ${f2(P[1])})`)+stat('f(w, b)',f2(f(...P)))+stat('∂f/∂w = 2(w − 1)',f2(gw))+stat('∂f/∂b = 6(b + 0.5)',f2(gb))+stat('Gradient ∇f',`[${f2(gw)}, ${f2(gb)}]`,1)};
 ptr(c,Wd,H,p=>{P=[-4+(p.x-30)/(Wd-40)*8,-3+(H-22-p.y)/(H-32)*5.5];draw()});draw();onTheme(draw)};
function rgbOf(c){c=(c||'').trim();if(c[0]==='#'){if(c.length===4)c='#'+[...c.slice(1)].map(x=>x+x).join('');return[1,3,5].map(i=>parseInt(c.slice(i,i+2),16))}const m=c.match(/[\d.]+/g);return m?m.slice(0,3).map(Number):[128,128,128]}
MX.rgbOf=rgbOf;

const GDF={bowl:['bowl: (w − 3)² + 1',w=>(w-3)**2+1,w=>2*(w-3),[-2,8],[0,20]],bumpy:['bumpy: two valleys',w=>.15*(w-3)**2+1.6*Math.sin(1.4*w)+2,w=>.3*(w-3)+2.24*Math.cos(1.4*w),[-3,9],[-1,10]]};
W.gd1=el=>{bench(el,'Simulator','Gradient descent, one step at a time',`<div class="row">${seg('f',Object.entries(GDF).map(([k,v])=>[k,v[0]]),'bowl')}</div><div class="row">${range('lr','Learning rate η',.01,1.1,.01,.1)}${range('s','Start w',-2,8,.1,-1)}</div><div class="row"><button class="btn" type="button" data-a="1">Step</button><button class="btn ghost" type="button" data-a="20">Run 20 steps</button><button class="btn ghost" type="button" data-a="r">Reset</button></div><canvas data-c></canvas><div class="stats" data-s></div><p class="tutor" data-t></p>`);
 let K='bowl',path=[];const c=$('[data-c]',el);const reset=()=>{path=[g(el,'s')];draw()};
 const draw=()=>{const[nm,f,df,xr,yr]=GDF[K];so(el,'lr',g(el,'lr').toFixed(2));so(el,'s',g(el,'s').toFixed(1));const x=setupCanvas(c,600,300),F=frame(x,el,600,300,xr,yr,{xl:'w',yl:'loss'});curve(x,F,f,xr[0],xr[1],cv(el,'--ink'),2.5);
  x.strokeStyle=cv(el,'--m2');x.lineWidth=1.5;x.beginPath();path.forEach((w,i)=>{const px=F.X(Math.max(xr[0]-5,Math.min(xr[1]+5,w))),py=F.Y(f(w));i?x.lineTo(px,py):x.moveTo(px,py)});x.stroke();
  path.forEach((w,i)=>dot(x,F.X(w),F.Y(f(w)),i===path.length-1?7:4,i===path.length-1?cv(el,'--c'):cv(el,'--m2')));const w=path[path.length-1];
  $('[data-s]',el).innerHTML=stat('Step',path.length-1)+stat('w',f2(w,3),1)+stat('Loss',f2(f(w),3))+stat('Slope',f2(df(w),3))+stat('Next move −η·slope',f2(-g(el,'lr')*df(w),3));
  const dW=path.length>2?Math.abs(path[path.length-1]-path[path.length-2]):0,prev=path.length>2?Math.abs(path[path.length-2]-path[path.length-3]):0;
  $('[data-t]',el).textContent=!isFinite(w)||Math.abs(w)>1e3?'Diverged! The learning rate is so big each step overshoots further. Lower η and reset.':path.length<3?'Press Step and watch the dot roll downhill.':dW>prev&&dW>.05?'The steps are growing: you are overshooting. Try a smaller learning rate.':Math.abs(df(w))<1e-3?'Converged: the slope is basically zero. '+(K==='bumpy'?'Is this the deepest valley? Try another start.':''):'Getting there. Notice steps shrink as the slope flattens.'};
 el.addEventListener('click',e=>{const a=e.target.closest('[data-a]');if(!a)return;if(a.dataset.a==='r'){reset();return}const df=GDF[K][2],lr=g(el,'lr');for(let i=0;i<+a.dataset.a;i++){const w=path[path.length-1];if(!isFinite(w)||Math.abs(w)>1e6)break;path.push(w-lr*df(w))}draw()});
 bindSeg(el,'f',v=>{K=v;reset()});el.addEventListener('input',e=>{if(e.target.dataset.k==='s')reset();else draw()});reset();onTheme(draw)};

const ACT={sig:['sigmoid',sig,x=>sig(x)*(1-sig(x)),'--m3'],tanh:['tanh',Math.tanh,x=>1-Math.tanh(x)**2,'--m1'],relu:['ReLU',x=>Math.max(0,x),x=>x>0?1:0,'--m2'],gelu:['GELU',x=>.5*x*(1+Math.tanh(.7978845608*(x+.044715*x**3))),x=>{const h=1e-4;return(ACT.gelu[1](x+h)-ACT.gelu[1](x-h))/(2*h)},'--m4']};
W.act=el=>{bench(el,'Compare','Activation functions and their slopes',`<div class="row">${Object.entries(ACT).map(([k,v])=>`<label class="gotit" style="margin:0;border-color:var(${v[3]})"><input type="checkbox" id="${uid()}" data-ac="${k}" ${k!=='gelu'?'checked':''}>${v[0]}</label>`).join('')}<label class="gotit" style="margin:0"><input type="checkbox" id="${uid()}" data-dv>show derivatives (dashed)</label></div>${range('x','Input x',-6,6,.1,1.5)}<canvas data-c></canvas><div class="stats" data-s></div>`);
 const c=$('[data-c]',el);const draw=()=>{const X=g(el,'x');so(el,'x',X.toFixed(1));const x=setupCanvas(c,600,300),F=frame(x,el,600,300,[-6,6],[-1.3,3],{});const dv=$('[data-dv]',el).checked;let s='';
  Object.entries(ACT).forEach(([k,[nm,f,df,col]])=>{if(!$(`[data-ac="${k}"]`,el).checked)return;curve(x,F,f,-6,6,cv(el,col),3);if(dv)curve(x,F,df,-6,6,cv(el,col),2,300,[5,4]);dot(x,F.X(X),F.Y(f(X)),5,cv(el,col));s+=stat(`${nm}(${X.toFixed(1)}) · slope`,`${f2(f(X),3)} · ${f2(df(X),3)}`)});
  x.strokeStyle=cv(el,'--muted');x.setLineDash([3,3]);x.beginPath();x.moveTo(F.X(X),F.Y(-1.3));x.lineTo(F.X(X),F.Y(3));x.stroke();x.setLineDash([]);$('[data-s]',el).innerHTML=s||stat('Tip','Tick at least one function')};
 el.addEventListener('input',draw);el.addEventListener('change',draw);draw();onTheme(draw)};

W.riemann=el=>{bench(el,'Try it','Total orders = area under the orders-per-hour curve',`<div class="row">${range('n','Number of rectangles',2,80,1,6)}${seg('m',[['l','left edge'],['m','midpoint']],'l')}</div><canvas data-c></canvas><div class="stats" data-s></div>`);
 const f=t=>40+260*Math.exp(-((t-13)**2)/1.6)+380*Math.exp(-((t-20.5)**2)/2.2);let ex=0;for(let i=0;i<20000;i++){const t=10+13*(i+.5)/20000;ex+=f(t)*13/20000}
 let M='l';const c=$('[data-c]',el);const draw=()=>{const n=g(el,'n');so(el,'n',n);const x=setupCanvas(c,600,300),F=frame(x,el,600,300,[10,23],[0,450],{xl:'hour of day',yl:'orders / hour',xstep:1});const dx=13/n;let s=0;
  for(let i=0;i<n;i++){const a=10+i*dx,t=M==='l'?a:a+dx/2,h=f(t);s+=h*dx;x.fillStyle=cv(el,'--c');x.globalAlpha=.28;x.fillRect(F.X(a),F.Y(h),F.X(a+dx)-F.X(a),F.Y(0)-F.Y(h));x.globalAlpha=.8;x.strokeStyle=cv(el,'--c');x.lineWidth=1;x.strokeRect(F.X(a),F.Y(h),F.X(a+dx)-F.X(a),F.Y(0)-F.Y(h))}x.globalAlpha=1;
  curve(x,F,f,10,23,cv(el,'--ink'),2.5);$('[data-s]',el).innerHTML=stat('Sum of rectangles',fmt(s)+' orders',1)+stat('True area (integral)',fmt(ex)+' orders')+stat('Error',(Math.abs(s-ex)/ex*100).toFixed(2)+'%')};
 bindSeg(el,'m',v=>{M=v;draw()});el.addEventListener('input',draw);draw();onTheme(draw)};
})();
