<?php
require_once "config/db.php";
// include "includes/header.php";

 // ✅ REQUIRED for $_SESSION

$msg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $email = trim($_POST["email"]);
  $password = $_POST["password"];

  $stmt = $conn->prepare("SELECT id,name,password_hash,role FROM users WHERE email=? LIMIT 1");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $result = $stmt->get_result();
  $user = $result->fetch_assoc();

  if ($user && password_verify($password, $user["password_hash"])) {

    $_SESSION["user_id"] = $user["id"];
    $_SESSION["name"] = $user["name"];
    $_SESSION["role"] = $user["role"];

    // ✅ ADMIN -> admin/index.php | USER -> index.php
    if ($user["role"] === "ADMIN") {
      header("Location: admin/index.php");
    } else {
      header("Location: index.php");
    }
    exit;

  } else {
    $msg = "<div class='flash'><i class='fa-solid fa-triangle-exclamation'></i> Invalid email or password</div>";
  }
}
?>

<!-- ✅ DO NOT CHANGE YOUR PHP LOGIC ABOVE. ONLY REPLACE YOUR HTML/CSS/JS PART WITH THIS DESIGN PART. -->

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
  :root{
    --bg1:#eef2f7;
    --bg2:#e6ebf3;
    --card:#ffffff;
    --text:#0f172a;
    --muted:#64748b;
    --line:#e5e7eb;

    --brand:#2563eb;
    --brand2:#7c3aed;
    --good:#22c55e;
    --bad:#ef4444;

    --shadow: 0 22px 60px rgba(2,6,23,.12);
    --radius: 18px;
  }

  *{ box-sizing:border-box; }
  html,body{ height:100%; }

  body{
    margin:0;
    min-height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:24px;

    background:
      radial-gradient(600px 320px at 15% 12%, rgba(37,99,235,.20), transparent 60%),
      radial-gradient(520px 320px at 85% 18%, rgba(124,58,237,.20), transparent 60%),
      radial-gradient(600px 360px at 35% 92%, rgba(34,197,94,.12), transparent 60%),
      linear-gradient(180deg, var(--bg1), var(--bg2));

    font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
    color: var(--text);
    overflow-x:hidden;
  }

  .page{
    width:100%;
    display:flex;
    justify-content:center;
    animation: pageIn .55s ease both;
  }
  @keyframes pageIn{
    from{ opacity:0; transform: translateY(10px); }
    to{ opacity:1; transform: translateY(0); }
  }

  .blob{
    position:fixed;
    width:520px; height:520px;
    border-radius:999px;
    filter: blur(45px);
    opacity:.28;
    z-index:-1;
    animation: floaty 7s ease-in-out infinite;
  }
  .b1{ left:-160px; top:-160px; background: rgba(37,99,235,.65); }
  .b2{ right:-170px; top:-120px; background: rgba(124,58,237,.65); animation-delay: -1.2s; }
  .b3{ left:18%; bottom:-220px; background: rgba(8, 12, 9, 0.55); animation-delay: -2.4s; }
  @keyframes floaty{
    0%,100%{ transform: translate(0,0) scale(1); }
    50%{ transform: translate(20px,-18px) scale(1.03); }
  }

  .auth{
    width: min(1020px, 100%);
    display:grid;
    grid-template-columns: 1.15fr 1fr;
    gap: 18px;
    align-items: stretch;
  }

  .promo{
    border: 1px solid var(--line);
    border-radius: var(--radius);
    background: linear-gradient(135deg, #ffffff, #f8fafc);
    box-shadow: var(--shadow);
    position:relative;
    overflow:hidden;
    padding: 26px;
    transform: translateZ(0);
  }

  .promo:before{
    content:"";
    position:absolute;
    inset:-2px;
    background:
      radial-gradient(520px 260px at 22% 22%, rgba(37,99,235,.22), transparent 60%),
      radial-gradient(520px 260px at 82% 40%, rgba(124,58,237,.20), transparent 60%),
      radial-gradient(520px 260px at 45% 92%, rgba(34,197,94,.14), transparent 60%);
    filter: blur(12px);
    opacity:.95;
    pointer-events:none;
  }
  .promo > *{ position:relative; }

  .brand{
    display:flex;
    align-items:center;
    gap:12px;
    margin-bottom: 12px;
  }
  .logo-img{
    width:46px;
    height:46px;
    border-radius: 14px;
    object-fit: cover;
    background:#fff;
    border: 1px solid var(--line);
    box-shadow: 0 14px 28px rgba(2,6,23,.10);
  }
  .brand h1{ margin:0; font-size:18px; letter-spacing:.2px; }
  .brand p{ margin:2px 0 0; color:var(--muted); font-size:13px; }

  .promo-title{
    margin: 14px 0 10px;
    font-size: 34px;
    line-height: 1.08;
    letter-spacing:-.3px;
  }
  .promo-sub{
    margin:0 0 18px;
    color: var(--muted);
    font-size: 14px;
    max-width: 60ch;
  }

  .feat{
    display:grid;
    gap:10px;
    margin-top: 10px;
  }
  .feat .item{
    display:flex;
    gap:12px;
    align-items:flex-start;
    padding: 12px;
    border: 1px solid var(--line);
    background: rgba(248,250,252,.86);
    border-radius: 14px;
    transition: transform .18s ease, box-shadow .18s ease, background .18s ease;
  }
  .feat .item:hover{
    transform: translateY(-2px);
    box-shadow: 0 16px 30px rgba(2,6,23,.08);
    background:#fff;
  }
  .feat i{
    width:36px;height:36px;border-radius:12px;
    display:grid;place-items:center;
    background: #eef2ff;
    border: 1px solid #e5e7eb;
    color: #4338ca;
    flex: 0 0 36px;
  }
  .feat .t{ margin:0 0 2px; font-weight:800; font-size:13px; }
  .feat .d{ margin:0; color:var(--muted); font-size:12.6px; line-height:1.35; }

  .card{
    border: 1px solid var(--line);
    border-radius: var(--radius);
    background: var(--card);
    box-shadow: var(--shadow);
    overflow:hidden;
    position:relative;
    transform: translateZ(0);
  }

  .card:before{
    content:"";
    position:absolute;
    left:-2px; right:-2px; top:-2px;
    height: 88px;
    background: linear-gradient(90deg, rgba(37,99,235,.22), rgba(124,58,237,.22));
    filter: blur(10px);
    opacity:.65;
    pointer-events:none;
  }

  .head{ padding:22px 22px 10px; position:relative; }
  .head h2{
    margin:0;
    font-size:22px;
    display:flex;
    align-items:center;
    gap:10px;
    letter-spacing:.2px;
  }
  .head h2 i{ color: #4f46e5; }
  .head p{ margin:8px 0 0; color:var(--muted); font-size:13px; }

  .body{ padding:12px 22px 22px; position:relative; }

  .flash{
    margin: 10px 0 12px;
    padding: 10px 12px;
    border-radius: 14px;
    border: 1px solid #fee2e2;
    background: #fff1f2;
    font-size: 13px;
    display:flex;
    gap:10px;
    align-items:flex-start;
    color:#991b1b;
    animation: pop .22s ease both;
  }
  @keyframes pop{
    from{ opacity:0; transform: translateY(-6px) scale(.98); }
    to{ opacity:1; transform: translateY(0) scale(1); }
  }
  .flash i{ margin-top:2px; }

  .field{ margin-top:12px; }
  .label{ display:block; margin-bottom:6px; color:var(--muted); font-size:12px; }

  .input-wrap{ position:relative; }

  .input-wrap i{
    position:absolute;
    left:12px;
    top:50%;
    transform: translateY(-50%);
    color: #64748b;
    pointer-events:none;
  }

  /* ✅ FIX: give space for eye button */
  .input{
    width:100%;
    padding: 12px 48px 12px 40px; /* right padding increased */
    border-radius: 14px;
    border: 1px solid #e5e7eb;
    outline:none;
    background: #f8fafc;
    color: var(--text);
    transition: .15s ease;
  }
  .input::placeholder{ color: #94a3b8; }
  .input:focus{
    border-color: rgba(37,99,235,.55);
    box-shadow: 0 0 0 4px rgba(37,99,235,.16);
    background:#fff;
  }

  /* ✅ FIX: make eye button a real clickable button */
  .toggle-pass{
    position:absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    width: 36px;
    height: 36px;
    display:grid;
    place-items:center;
    border: 1px solid #e5e7eb;
    background: #ffffff;
    color: #64748b;
    cursor:pointer;
    padding: 0;
    border-radius: 10px;
    z-index: 2; /* important */
    transition: background .12s ease, transform .12s ease, box-shadow .12s ease;
  }
  .toggle-pass:hover{
    background: rgba(2,6,23,.04);
    box-shadow: 0 10px 24px rgba(2,6,23,.08);
  }
  .toggle-pass:active{ transform: translateY(-50%) scale(.98); }

  .btn{
    width:100%;
    margin-top: 16px;
    border: 0;
    cursor:pointer;
    padding: 12px 14px;
    border-radius: 14px;
    font-weight: 900;
    letter-spacing:.2px;
    color: #fff;
    background: linear-gradient(90deg, var(--brand), var(--brand2));
    box-shadow: 0 18px 40px rgba(37,99,235,.18);
    transition: transform .12s ease, filter .12s ease, box-shadow .12s ease;
    position:relative;
    overflow:hidden;
  }
  .btn:after{
    content:"";
    position:absolute;
    inset:-40% -30%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,.35), transparent);
    transform: translateX(-60%) rotate(10deg);
    transition: transform .55s ease;
    pointer-events:none;
  }
  .btn:hover{ transform: translateY(-1px); filter: brightness(1.05); box-shadow: 0 22px 52px rgba(37,99,235,.22); }
  .btn:hover:after{ transform: translateX(45%) rotate(10deg); }
  .btn:active{ transform: translateY(0px) scale(.99); }

  .alt{
    margin-top: 14px;
    text-align:center;
    color: var(--muted);
    font-size: 13px;
  }
  .alt a{
    color: var(--brand2);
    text-decoration:none;
    font-weight:900;
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding: 8px 10px;
    border-radius: 12px;
    transition: background .15s ease, transform .15s ease;
  }
  .alt a:hover{
    background: rgba(124,58,237,.10);
    transform: translateY(-1px);
  }

  .transition{
    position: fixed;
    inset: 0;
    background:
      radial-gradient(600px 320px at 15% 12%, rgba(37,99,235,.28), transparent 60%),
      radial-gradient(520px 320px at 85% 18%, rgba(124,58,237,.28), transparent 60%),
      linear-gradient(180deg, rgba(238,242,247,.92), rgba(230,235,243,.96));
    backdrop-filter: blur(10px);
    display:grid;
    place-items:center;
    opacity:0;
    pointer-events:none;
    z-index: 9999;
    transition: opacity .28s ease;
  }
  .transition.on{ opacity:1; pointer-events:auto; }

  .loader{
    width: 92px;
    height: 92px;
    border-radius: 999px;
    border: 10px solid rgba(15,23,42,.08);
    border-top-color: rgba(37,99,235,.70);
    animation: spin .85s linear infinite;
    box-shadow: 0 22px 60px rgba(2,6,23,.12);
  }
  @keyframes spin{ to{ transform: rotate(360deg); } }

  .tlabel{
    margin-top:14px;
    font-weight:900;
    color: rgba(15,23,42,.80);
    letter-spacing:.2px;
    font-size: 14px;
    text-align:center;
  }

  @media (prefers-reduced-motion: reduce){
    .page, .blob, .feat .item, .btn:after, .loader{ animation:none !important; transition:none !important; }
  }

  @media (max-width: 860px){
    .auth{ grid-template-columns: 1fr; }
    .promo{ display:none; }
  }
</style>

<div class="blob b1"></div>
<div class="blob b2"></div>
<div class="blob b3"></div>

<div id="transition" class="transition" aria-hidden="true">
  <div style="display:grid; place-items:center;">
    <div class="loader"></div>
    <div class="tlabel">Opening Register…</div>
  </div>
</div>

<div class="page">
  <div class="auth">

    <section class="promo">
      <div class="brand">
        <img class="logo-img" src="assets/images/logo.png" alt="Fustal Bajar Logo">
        <div>
          <h1>Fustal Bajar</h1>
          <p>Platform to buy Football Products</p>
        </div>
      </div>

      <h3 class="promo-title">Welcome back 👋</h3>
      <p class="promo-sub">
        Log in to continue shopping, manage your cart, and track orders with a secure account.
      </p>

      <div class="feat">
        <div class="item">
          <i class="fa-solid fa-shield-halved"></i>
          <div>
            <p class="t">Secure login</p>
            <p class="d">Passwords are verified securely using hashing.</p>
          </div>
        </div>
        <div class="item">
          <i class="fa-solid fa-bag-shopping"></i>
          <div>
            <p class="t">Faster checkout</p>
            <p class="d">Keep your cart and checkout quickly.</p>
          </div>
        </div>
        <div class="item">
          <i class="fa-solid fa-truck-fast"></i>
          <div>
            <p class="t">Track orders</p>
            <p class="d">See your order status anytime.</p>
          </div>
        </div>
      </div>
    </section>

    <section class="card">
      <div class="head">
        <h2><i class="fa-solid fa-right-to-bracket"></i> Login</h2>
        <p>Enter your email and password to continue.</p>
      </div>

      <div class="body">
        <?= $msg ?>

        <form method="POST" autocomplete="on">
          <div class="field">
            <label class="label" for="email">Email</label>
            <div class="input-wrap">
              <i class="fa-solid fa-envelope"></i>
              <input id="email" class="input" type="email" name="email" placeholder="you@example.com" required>
            </div>
          </div>

          <div class="field">
            <label class="label" for="password">Password</label>
            <div class="input-wrap">
              <i class="fa-solid fa-lock"></i>
              <input id="password" class="input" type="password" name="password" placeholder="Your password" required>
              <!-- ✅ eye works -->
              <button class="toggle-pass" type="button" onclick="togglePassword()" aria-label="Show/Hide password">
                <i id="eye" class="fa-regular fa-eye"></i>
              </button>
            </div>
          </div>

          <button class="btn" type="submit"><i class="fa-solid fa-unlock-keyhole"></i> Login</button>

          <div class="alt">
            Don’t have an account?
            <a href="register.php" onclick="return goRegister(event)">
              <i class="fa-solid fa-user-plus"></i> Register
            </a>
          </div>
        </form>
      </div>
    </section>

  </div>
</div>

<script>
  function togglePassword(){
    const pass = document.getElementById("password");
    const eye = document.getElementById("eye");
    const hidden = pass.type === "password";
    pass.type = hidden ? "text" : "password";
    eye.className = hidden ? "fa-regular fa-eye-slash" : "fa-regular fa-eye";
  }

  function goRegister(e){
    e.preventDefault();
    const overlay = document.getElementById("transition");
    overlay.classList.add("on");
    setTimeout(() => {
      window.location.href = "register.php";
    }, 320);
    return false;
  }
</script>