<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>2048 Evolution – Daily Board</title>

<style>
body{
  font-family:system-ui,sans-serif;
  background:#0f1220;
  color:#fff;
  display:flex;
  justify-content:center;
  padding:20px 0;
  margin:0;
}

.game{
  width:100%;
  max-width:380px;
  padding:0 12px;
}

h1{text-align:center;margin-bottom:4px;font-size:22px}
.sub{text-align:center;font-size:12px;opacity:.7;margin-bottom:10px}

.board{
  display:grid;
  grid-template-columns:repeat(4,1fr);
  gap:8px;
  background:#1a1f3a;
  padding:8px;
  border-radius:14px;
  touch-action:none; /* penting untuk swipe */
}

.tile{
  aspect-ratio:1;
  border-radius:12px;
  display:flex;
  align-items:center;
  justify-content:center;
  font-weight:700;
  font-size:12px;
  background:#2a2f55;
  text-align:center;
  transition:background .15s, transform .12s ease-out;
}

.tile.spawn{ animation:spawnPop .15s ease-out }
.tile.merge{ animation:mergePop .18s ease-out }

@keyframes spawnPop{
  from{transform:scale(.6)}
  to{transform:scale(1)}
}
@keyframes mergePop{
  0%{transform:scale(1)}
  50%{transform:scale(1.2)}
  100%{transform:scale(1)}
}

.msg{text-align:center;margin-top:8px;font-size:14px;min-height:20px}
.hint{text-align:center;font-size:12px;opacity:.6;margin-top:2px}

button{
  width:100%;
  margin-top:12px;
  padding:12px;
  border-radius:10px;
  border:none;
  background:#5562ff;
  color:#fff;
  font-weight:600;
  cursor:pointer;
}

.leaderboard{
  margin-top:14px;
  background:#1a1f3a;
  border-radius:14px;
  padding:12px;
}

.leaderboard h3{
  margin:0 0 6px;
  font-size:14px;
  text-align:center;
}

.leaderboard li{
  font-size:13px;
  display:flex;
  justify-content:space-between;
  padding:4px 0;
  opacity:.85;
}
.leaderboard li.me{color:#ffd54f;font-weight:700}

.overlay{
  position:fixed;
  inset:0;
  background:rgba(15,18,32,.95);
  display:flex;
  align-items:center;
  justify-content:center;
  z-index:10;
}
.overlay-box{
  width:90%;
  max-width:300px;
  background:#1a1f3a;
  padding:16px;
  border-radius:14px;
  text-align:center;
}
.overlay input{
  width:100%;
  padding:12px;
  margin-top:8px;
  border-radius:10px;
  border:none;
}
</style>
</head>

<body>

<div class="overlay" id="nameOverlay">
  <div class="overlay-box">
    <h3>Masukkan Nama Kamu</h3>
    <input id="playerNameInput">
    <button onclick="saveName()">Mulai</button>
  </div>
</div>

<div class="game">
  <h1>2048 Evolution</h1>
  <div class="sub">Daily Shared Board</div>

  <div class="board" id="board"></div>
  <div class="msg" id="msg"></div>
  <div class="hint" id="hint">Geser layar</div>

  <button onclick="resetGame()">Mulai Ulang Hari Ini</button>

  <div class="leaderboard">
    <h3>🏆 Leaderboard Hari Ini</h3>
    <ol id="leaderboard"></ol>
  </div>
</div>

<script>
const EVOLUTION=["Atom","Molekul","Sel","Organisme","Manusia","Desa","Kota","Negara","Planet","Bintang","Galaksi"];
const todaySeed=new Date().toISOString().slice(0,10);
let seed=hash(todaySeed);

function hash(str){let h=0;for(let c of str)h=Math.imul(31,h)+c.charCodeAt(0);return Math.abs(h)}
function random(){seed=(seed*9301+49297)%233280;return seed/233280}

let board=Array(16).fill(null);
let mergedIndexes=[];
let spawnedIndex=null;
const msg=document.getElementById("msg");

function saveName(){
  const n=playerNameInput.value.trim();
  if(!n)return;
  localStorage.setItem("playerName-"+todaySeed,n);
  nameOverlay.style.display="none";
  init();
}
function getPlayerName(){return localStorage.getItem("playerName-"+todaySeed)}

function init(){
  board.fill(null);
  spawn(); spawn();
  render(true);
  renderLeaderboard();
}

function spawn(){
  let empty=board.map((v,i)=>v===null?i:null).filter(v=>v!==null);
  if(!empty.length)return;
  spawnedIndex=empty[Math.floor(random()*empty.length)];
  board[spawnedIndex]=random()>0.85?1:0;
}

function render(initial=false){
  boardEl.innerHTML="";
  board.forEach((v,i)=>{
    let d=document.createElement("div");
    d.className="tile";
    if(v!==null){
      d.textContent=EVOLUTION[v];
      d.style.background=`hsl(${v*28},70%,60%)`;
      if(i===spawnedIndex&&!initial)d.classList.add("spawn");
      if(mergedIndexes.includes(i))d.classList.add("merge");
    }
    boardEl.appendChild(d);
  });
}

function slide(row,idxMap){
  let arr=row.map((v,i)=>({v,i})).filter(o=>o.v!==null);
  for(let i=0;i<arr.length-1;i++){
    if(arr[i].v===arr[i+1].v){
      arr[i].v++;
      mergedIndexes.push(idxMap[arr[i].i]);
      arr[i+1].v=null;
    }
  }
  return arr.filter(o=>o.v!==null).map(o=>o.v);
}

function move(dir){
  mergedIndexes=[];
  spawnedIndex=null;
  let before=board.join();

  for(let i=0;i<4;i++){
    let idx=[0,1,2,3].map(j=>{
      if(dir==="left")return i*4+j;
      if(dir==="right")return i*4+(3-j);
      if(dir==="up")return j*4+i;
      if(dir==="down")return (3-j)*4+i;
    });
    let row=slide(idx.map(i=>board[i]),idx);
    idx.forEach((i,j)=>board[i]=row[j]??null);
  }

  if(before!==board.join()){
    spawn();
    checkAlmostWin();
    saveScore();
    render();
  }
}

function checkAlmostWin(){
  let max=Math.max(...board.filter(v=>v!==null));
  msg.textContent=max>=7&&max<9
    ?"⚡ Tinggal 1 langkah lagi menuju evolusi besar..."
    :max>=9?"🔥 Kamu di atas rata-rata pemain hari ini!":"";
}

function saveScore(){
  let max=Math.max(...board.filter(v=>v!==null));
  let k="score-"+todaySeed;
  if(max>(localStorage.getItem(k)||0)){
    localStorage.setItem(k,max);
    renderLeaderboard();
  }
}

function renderLeaderboard(){
  seed=hash(todaySeed+"lb");
  let npc=[];
  for(let i=0;i<9;i++)npc.push({name:"NPC-"+(i+1),score:6+Math.floor(random()*4)});
  npc.push({name:getPlayerName(),score:+localStorage.getItem("score-"+todaySeed)||0,me:true});
  npc.sort((a,b)=>b.score-a.score);

  leaderboard.innerHTML="";
  npc.slice(0,10).forEach((p,i)=>{
    let li=document.createElement("li");
    if(p.me)li.classList.add("me");
    li.innerHTML=`<span>#${i+1} ${p.name}</span><span>${EVOLUTION[p.score]||"-"}</span>`;
    leaderboard.appendChild(li);
  });
}

/* Keyboard */
window.addEventListener("keydown",e=>{
  if(e.key==="ArrowLeft")move("left");
  if(e.key==="ArrowRight")move("right");
  if(e.key==="ArrowUp")move("up");
  if(e.key==="ArrowDown")move("down");
});

/* TOUCH SWIPE */
const boardEl=document.getElementById("board");
let sx=0, sy=0;

boardEl.addEventListener("touchstart",e=>{
  sx=e.touches[0].clientX;
  sy=e.touches[0].clientY;
},{passive:true});

boardEl.addEventListener("touchend",e=>{
  let dx=e.changedTouches[0].clientX-sx;
  let dy=e.changedTouches[0].clientY-sy;
  if(Math.abs(dx)<30 && Math.abs(dy)<30)return;

  if(Math.abs(dx)>Math.abs(dy)){
    dx>0?move("right"):move("left");
  }else{
    dy>0?move("down"):move("up");
  }
});

function resetGame(){seed=hash(todaySeed);init()}

if(!getPlayerName()){
  nameOverlay.style.display="flex";
}else{
  nameOverlay.style.display="none";
  init();
}

/* Hint adaptif */
if(!("ontouchstart" in window)){
  document.getElementById("hint").textContent="Gunakan tombol panah";
}
</script>
</body>
</html>
