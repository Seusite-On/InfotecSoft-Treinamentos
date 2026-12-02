<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#0A1F44">
<title><?= $e($title ?? 'Zenim') ?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%231E6FE0'/%3E%3Ctext x='32' y='45' font-family='Arial' font-weight='800' font-size='38' text-anchor='middle' fill='%23fff'%3EZ%3C/text%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}html,body{margin:0;min-height:100%}
body{font-family:Inter,system-ui,sans-serif;color:#fff;background:radial-gradient(900px 520px at 12% 10%,#123A7A 0%,transparent 60%),radial-gradient(700px 480px at 95% 95%,#0B4FA8 0%,transparent 55%),linear-gradient(140deg,#050F24,#0A1F44 50%,#0C2A5C);background-attachment:fixed}
a{color:#9CD0FF;text-decoration:none}a:hover{color:#CFE3FF}h1,h2,p{margin:0}
@keyframes zUp{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:none}}
@keyframes zShine{to{background-position:-200% 0}}@keyframes zSweep{60%,100%{left:140%}}
header{max-width:1180px;margin:0 auto;padding:20px 24px;display:flex;align-items:center;justify-content:space-between;gap:16px}
.brand{display:flex;align-items:center;gap:10px;color:#fff}.brand b{width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,#0B4FA8,#4C9BFF);box-shadow:0 0 18px rgba(76,155,255,.45);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:19px}.brand span{font-weight:800;font-size:22px;letter-spacing:-.02em}
main{display:flex;justify-content:center;padding:12px 18px 56px}
.card{width:100%;max-width:520px;background:rgba(10,31,68,.6);border:1px solid rgba(140,190,255,.22);backdrop-filter:blur(10px);border-radius:18px;padding:32px;box-shadow:0 30px 80px rgba(0,0,0,.4);animation:zUp .7s cubic-bezier(.22,.8,.24,1) both}
.card.wide{max-width:1180px}
.tag{display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:#86EFAC;border:1px solid rgba(134,239,172,.35);background:rgba(34,197,94,.12);border-radius:99px;padding:6px 12px;margin-bottom:16px}
h1{font-size:28px;line-height:1.15;font-weight:800;letter-spacing:-.025em;margin-bottom:8px}
.shine{background:linear-gradient(90deg,#6FAEFF,#CFE3FF,#6FAEFF);background-size:200% 100%;-webkit-background-clip:text;background-clip:text;color:transparent;animation:zShine 5s linear infinite}
.lead{font-size:15px;line-height:1.6;color:rgba(220,232,255,.75);margin-bottom:22px}
.row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.f{margin-bottom:14px}.f label{display:block;font-size:13px;font-weight:600;color:#DCE6F5;margin-bottom:6px}
.in{display:flex;align-items:center;background:rgba(5,15,36,.65);border:1px solid rgba(140,190,255,.28);border-radius:10px;transition:border-color .2s,box-shadow .2s}
.in:focus-within{border-color:#4C9BFF;box-shadow:0 0 0 4px rgba(76,155,255,.18)}.in.err{border-color:#F87171}
.in input{flex:1;min-width:0;background:transparent;border:0;outline:0;color:#fff;font:500 15px Inter,sans-serif;padding:13px 14px}
.in span{padding:0 12px 0 0;color:rgba(200,220,255,.55);font-weight:600;font-size:14px;white-space:nowrap}.in .pre{padding:0 0 0 14px}
.e{font-size:12.5px;color:#FCA5A5;margin-top:5px;min-height:0}
.btn{position:relative;overflow:hidden;width:100%;height:50px;border:0;border-radius:11px;cursor:pointer;color:#fff;font:700 16px Inter,sans-serif;background:linear-gradient(135deg,#0F2D5C,#0B4FA8 55%,#1E6FE0);box-shadow:0 4px 14px rgba(11,79,168,.45);display:flex;align-items:center;justify-content:center;gap:8px}
.btn::before{content:"";position:absolute;top:0;left:-100%;width:60%;height:100%;background:linear-gradient(90deg,transparent,rgba(255,255,255,.3),transparent);transform:skewX(-20deg);animation:zSweep 3.2s ease-in-out infinite}
.btn[disabled]{opacity:.6;cursor:wait}
.note{font-size:13px;color:rgba(200,220,255,.6);line-height:1.55;margin-top:14px;text-align:center}
.msg{background:rgba(248,113,113,.12);border:1px solid rgba(248,113,113,.35);color:#FECACA;border-radius:10px;padding:10px 12px;font-size:14px;margin-bottom:14px}
.ok{background:rgba(34,197,94,.12);border-color:rgba(134,239,172,.35);color:#BBF7D0}
footer{text-align:center;font-size:13px;color:rgba(200,220,255,.5);padding:18px}
@media(max-width:560px){.card{padding:24px 18px}.row{grid-template-columns:1fr;gap:0}h1{font-size:24px}}
@media(prefers-reduced-motion:reduce){*{animation:none!important}}
</style>
</head>
<body>
<header><a class="brand" href="https://zenim.me/"><b>Z</b><span>Zenim</span></a><a href="https://zenim.me/entrar" style="font-size:15px">Já sou cliente</a></header>
<main>
