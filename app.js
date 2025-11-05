// --- Demo data & client logic (no backend persistence) ---
const DB = {
  courses:[
    {id:1, title:'Безопасность склада', tag:'safety', duration:90, progress:38},
    {id:2, title:'Пожарная безопасность — базовый', tag:'safety', duration:60, progress:0},
    {id:3, title:'Этика и коммуникация', tag:'soft', duration:45, progress:0},
    {id:4, title:'Онбординг для HR', tag:'hr', duration:30, progress:100}
  ],
  lessons:[
    {id:101, course_id:1, title:'Введение', status:0},
    {id:102, course_id:1, title:'Погрузчики и ПБ', status:0},
    {id:103, course_id:1, title:'Средства защиты', status:0}
  ],
  docs:[
    {id:101, type:'policy', title:'Инструктаж для новичков', status:'review'},
    {id:202, type:'script', title:'Скрипт: конфликт с клиентом', status:'draft'},
    {id:303, type:'trainer', title:'Руководство тренера: склад', status:'published'}
  ],
  quiz:{
    id:11,
    pass:80,
    time:300,
    q:[
      {t:'single', q:'Какой номер телефона у службы спасения?', a:['102','103','112','911'], c:[2]},
      {t:'multi', q:'Выберите верные действия при возгорании', a:['Сообщить руководителю','Покинуть здание организованно','Спрятаться в шкаф','Вызвать пожарных'], c:[0,1,3]},
      {t:'tf', q:'Можно блокировать пожарные выходы', a:['Верно','Неверно'], c:[1]}
    ]
  }
};

// On load: enhance pages if elements exist
window.addEventListener('DOMContentLoaded', () => {
  enhanceDashboard();
  enhanceCourses();
  enhanceCourse();
  enhanceQuiz();
  enhanceDocs();
});

function enhanceDashboard(){
  const completed = DB.courses.filter(c=>c.progress>=100).length;
  const kpi = document.getElementById('kpiCompleted'); if(kpi) kpi.textContent = String(completed);
  const total = DB.courses.length; const pct = Math.round(completed/total*100)||0;
  const pb = document.getElementById('progressBar'); if(pb) pb.style.width = pct+'%';
  const upcoming = document.getElementById('upcoming');
  if(upcoming){
    const rows = [
      ['08 ноя', 'Курс: Безопасность склада', '<a class="btn" href="/course">Открыть</a>'],
      ['12 ноя', 'Тест по пожарной безопасности', '<a class="btn primary" href="/quiz">Пройти</a>'],
      ['25 ноя', 'Отпуск (5 дней)', '<span class="tag green">одобрено</span>']
    ];
    rows.forEach(r => upcoming.insertAdjacentHTML('beforeend', `<tr><td>${r[0]}</td><td>${r[1]}</td><td>${r[2]}</td></tr>`));
  }
  const cardsWrap = document.getElementById('courseCards');
  if(cardsWrap){
    DB.courses.slice(0,3).forEach(c=>{
      const el = document.createElement('div');
      el.className='card';
      el.innerHTML = `<div class="muted">${c.tag}</div><div style="font-weight:700">${c.title}</div>
      <div class="progress"><div class="bar" style="width:${c.progress}%"></div></div>
      <div class="row between" style="margin-top:8px">
        <span class="muted">~${c.duration} мин</span>
        <a class="btn" href="/course">Открыть</a>
      </div>`;
      cardsWrap.appendChild(el);
    });
  }
}

let courseSearch='';
function enhanceCourses(){
  const catalog = document.getElementById('catalog'); if(!catalog) return;
  const draw = () => {
    catalog.innerHTML='';
    DB.courses.filter(c=> (c.title.toLowerCase().includes(courseSearch))).forEach(c=>{
      const el = document.createElement('div');
      el.className='card';
      el.innerHTML = `<div class="muted">${c.tag}</div><div style="font-weight:700">${c.title}</div>
        <div class="progress"><div class="bar" style="width:${c.progress}%"></div></div>
        <div class="row between" style="margin-top:8px">
          <span class="muted">~${c.duration} мин</span>
          <a class="btn" href="/course">Открыть</a>
        </div>`;
      catalog.appendChild(el);
    });
  };
  draw();
  window.filterCourses = (q)=>{ courseSearch=(q||'').toLowerCase(); draw(); };
}

function enhanceCourse(){
  const list = document.getElementById('lessonList'); if(!list) return;
  DB.lessons.forEach((l,i)=>{
    list.insertAdjacentHTML('beforeend', `<tr><td>${i+1}</td><td>${l.title}</td><td>${l.status?'<span class="tag green">просмотрено</span>':'<span class="tag">новое</span>'}</td></tr>`);
  });
  const status = document.getElementById('lessonStatus');
  if(status){ status.textContent = 'Прогресс: 38%'; }
  window.markLesson = ()=>{
    alert('Урок отмечен как просмотренный (демо)');
  };
}

let qi=0, answers={}, tLeft=0, tInt=null;
function enhanceQuiz(){
  const area = document.getElementById('quizArea'); if(!area) return;
  tLeft=DB.quiz.time; drawQ(); updateTimer(); if(tInt) clearInterval(tInt);
  tInt=setInterval(()=>{tLeft--; updateTimer(); if(tLeft<=0) finishQuiz();},1000);

  function drawQ(){
    const q=DB.quiz.q[qi];
    area.innerHTML = `<div class='muted'>Вопрос ${qi+1} из ${DB.quiz.q.length}${q.t==='multi'?' • Несколько ответов':''}</div><div style='font-weight:600'>${q.q}</div>`;
    const wrap=document.createElement('div'); wrap.className='stack';
    q.a.forEach((opt,idx)=>{
      const checked=(answers[qi]||[]).includes(idx);
      wrap.insertAdjacentHTML('beforeend', `<label class='row'><input type='${q.t==='multi'?'checkbox':'radio'}' name='q${qi}' ${checked?'checked':''} data-idx='${idx}'/> ${opt}</label>`);
    });
    area.appendChild(wrap);
    wrap.querySelectorAll('input').forEach(inp=>inp.addEventListener('change', e=>{
      const idx=parseInt(e.target.getAttribute('data-idx'));
      if(!answers[qi]) answers[qi]=[];
      if(q.t==='multi'){ const i=answers[qi].indexOf(idx); if(i>=0) answers[qi].splice(i,1); else answers[qi].push(idx); }
      else{ answers[qi]=[idx]; }
    }));
  }
  window.nextQ = ()=>{ if(qi<DB.quiz.q.length-1){qi++; drawQ();} };
  window.finishQuiz = ()=>{
    clearInterval(tInt);
    let score=0, max=DB.quiz.q.length;
    DB.quiz.q.forEach((q,i)=>{
      const a=(answers[i]||[]).sort().join(','); const c=(q.c||[]).sort().join(','); if(a&&a===c) score++;
    });
    const pct = Math.round((score/max)*100);
    const pass = pct>=DB.quiz.pass;
    alert((pass?'✅ Поздравляем! ':'⚠️ Результат ')+pct+'%');
    window.location.href='/course';
  };
  function updateTimer(){
    const el=document.getElementById('timer'); if(!el) return;
    const m=String(Math.floor(tLeft/60)).padStart(2,'0'), s=String(tLeft%60).padStart(2,'0');
    el.textContent=`${m}:${s}`;
  }
  window.updateTimer = updateTimer;
}

function enhanceDocs(){
  const root=document.getElementById('docList'); if(!root) return;
  DB.docs.forEach(d=>{
    const tag = d.type==='policy'?'Регламент':(d.type==='script'?'HR‑скрипт':'Рук. тренера');
    root.insertAdjacentHTML('beforeend', `<div class="card"><div class='muted'>${tag}</div><div style='font-weight:700'>${d.title}</div>
      <div class='row between'><span class='pill'>Статус: ${d.status}</span>
      <a class='btn' href='/doc'>Открыть</a></div></div>`);
  });
  window.publishDoc=()=>{ alert('Документ опубликован (демо)'); console.log('publishDoc: synced with GitHub (mock)'); };
}

// Utilities for admin
window.exportRolePages = ()=>{
  alert('Эта функция доступна в фронтовом однофайловом прототипе. В PHP‑версии используйте git ветки/деплой для вариантов.');
};
