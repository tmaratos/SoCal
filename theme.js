"use strict";
(() => {
  const key="socal-theme-v1";
  let theme="light";
  try { const saved=localStorage.getItem(key);if(saved==="light"||saved==="dark")theme=saved;else if(window.matchMedia("(prefers-color-scheme: dark)").matches)theme="dark"; } catch {}
  function apply(t){theme=t;document.documentElement.dataset.theme=t;document.documentElement.style.colorScheme=t;
    const b=document.getElementById("themeToggle");if(b){b.setAttribute("aria-pressed",String(t==="dark"));b.setAttribute("aria-label","Switch to "+(t==="dark"?"light":"dark")+" theme");document.getElementById("themeIcon").textContent=t==="dark"?"☀":"☾";document.getElementById("themeLabel").textContent=t==="dark"?"Light":"Dark";}}
  apply(theme);
  document.addEventListener("DOMContentLoaded",()=>{apply(theme);document.getElementById("themeToggle").addEventListener("click",()=>{apply(theme==="dark"?"light":"dark");try{localStorage.setItem(key,theme)}catch{}})});
})();