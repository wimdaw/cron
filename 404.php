<?php http_response_code(404); ?><!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#f6f7fb">
<title>404 · 页面不存在</title>
<style>
:root{color-scheme:light;--bg:#f6f7fb;--surface:#fff;--ink:#171a26;--ink2:#4d5568;--ink3:#8a92a6;--line:#e8eaf1;--brand:#5b5bd6;--brand2:#8b5cf6;--soft:#eef0ff}
@media(prefers-color-scheme:dark){:root{color-scheme:dark;--bg:#0b0d14;--surface:#12151f;--ink:#f3f4f8;--ink2:#b2b8c8;--ink3:#7f879b;--line:rgba(255,255,255,.08);--brand:#818cf8;--brand2:#a78bfa;--soft:rgba(129,140,248,.13)}}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:radial-gradient(800px 500px at 10% 0%,rgba(99,102,241,.12),transparent 65%),radial-gradient(700px 500px at 100% 100%,rgba(20,184,166,.09),transparent 65%),var(--bg);color:var(--ink);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","PingFang SC","Microsoft YaHei",sans-serif;-webkit-font-smoothing:antialiased}
.shell{width:100%;max-width:620px;text-align:center}
.brand{display:flex;align-items:center;justify-content:center;gap:10px;margin-bottom:20px;font-weight:700;letter-spacing:-.02em}
.logo{width:38px;height:38px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,var(--brand),var(--brand2));box-shadow:0 10px 24px -10px rgba(99,102,241,.65)}
.logo svg{width:21px;height:21px}
.card{padding:38px 34px;border:1px solid var(--line);border-radius:24px;background:var(--surface);box-shadow:0 30px 70px -32px rgba(25,31,66,.35)}
.code{font-size:76px;line-height:1;font-weight:800;letter-spacing:-.08em;background:linear-gradient(120deg,var(--brand),var(--brand2),#14b8a6);-webkit-background-clip:text;background-clip:text;color:transparent;margin-bottom:8px}
h1{font-size:21px;margin:0 0 8px;letter-spacing:-.03em}
p{color:var(--ink3);font-size:12.5px;line-height:1.8;margin:0 auto;max-width:380px}
.actions{display:flex;justify-content:center;gap:8px;flex-wrap:wrap;margin-top:23px}
.btn{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:8px 18px;border:1px solid var(--line);border-radius:11px;background:var(--surface);color:var(--ink2);font-size:12.5px;font-weight:600;text-decoration:none}
.btn.primary{border-color:transparent;color:#fff;background:linear-gradient(135deg,var(--brand),var(--brand2));box-shadow:0 10px 24px -12px rgba(91,91,214,.6)}
@media(max-width:480px){.card{padding:30px 20px;border-radius:20px}.code{font-size:62px}}
</style>
</head>
<body>
<main class="shell">
  <div class="brand"><span class="logo"><svg viewBox="0 0 24 24" fill="none"><path d="M7.5 17.5a4 4 0 0 1-.5-7.97A5 5 0 0 1 16.5 8.5 4.5 4.5 0 0 1 17 17.5h-9.5Z" fill="#fff"/><path d="M8.3 13.1 10.6 15l1.9-3.3 1.6 2" stroke="#5b5bd6" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span>云监控</div>
  <section class="card">
    <div class="code">404</div>
    <h1>这个页面走丢了</h1>
    <p>你访问的地址不存在、已被移动，或者暂时不可用。可以返回首页重新开始。</p>
    <div class="actions"><a class="btn primary" href="/">返回首页</a><a class="btn" href="javascript:history.back(-1)">返回上一页</a></div>
  </section>
</main>
</body>
</html>