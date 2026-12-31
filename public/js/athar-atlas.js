/* Progressive catalog enhancements: all content visible without JS; no personal payload or third-party tracking. */
(function(){
  'use strict';
  var home=document.querySelector('.atlas-home');
  if(!home)return;
  var state={tools:{filter:'all',more:false,limit:8,query:''},offers:{filter:'all',more:true,limit:Infinity,query:''},courses:{filter:'all',more:false,limit:6,query:''}};
  function plain(s){return String(s||'').toLowerCase().replace(/[\u064b-\u0652]/g,'').replace(/[أإآ]/g,'ا').replace(/ة/g,'ه').replace(/ى/g,'ي').trim();}
  function update(key){
    var v=state[key],grid=home.querySelector('[data-catalog="'+key+'"]');if(!grid)return;
    var count=0,visible=0;
    Array.from(grid.children).forEach(function(card){var match=(v.filter==='all'||card.dataset.category===v.filter)&&(!v.query||plain(card.textContent).includes(plain(v.query)));if(match)count++;var show=match&&(v.more||v.filter!=='all'||v.query||count<=v.limit);card.hidden=!show;if(show)visible++;});
    var more=home.querySelector('[data-more="'+key+'"]');if(more){more.hidden=count<=v.limit||v.filter!=='all'||!!v.query;more.textContent=v.more?'عرض أقل':key==='tools'?'عرض الأدوات كلها':'عرض جميع المسارات';}
    var empty=home.querySelector('[data-empty="'+key+'"]');if(empty)empty.hidden=visible!==0;
  }
  Object.keys(state).forEach(function(key){var filters=home.querySelector('[data-filter-group="'+key+'"]');if(filters)filters.addEventListener('click',function(e){var button=e.target.closest('[data-filter]');if(!button)return;state[key].filter=button.dataset.filter;filters.querySelectorAll('button').forEach(function(b){b.setAttribute('aria-pressed',String(b===button));});update(key);});var more=home.querySelector('[data-more="'+key+'"]');if(more)more.addEventListener('click',function(){state[key].more=!state[key].more;update(key);});update(key);});
  var search=document.getElementById('atlas-tool-search');if(search)search.addEventListener('input',function(){state.tools.query=search.value.trim();update('tools');});
})();
