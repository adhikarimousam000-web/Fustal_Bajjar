<?php
require_once "config/db.php";

$msg = ""; // ✅ store message

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $name = trim($_POST["name"]);
  $email = trim($_POST["email"]);
  $password = $_POST["password"];

  if ($name=="" || $email=="" || strlen($password) < 6) {
    $msg = "<div class='flash error'><i class='fa-solid fa-triangle-exclamation'></i> Fill all fields (password min 6)</div>";
  } else {
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'USER')");
    $stmt->bind_param("sss", $name, $email, $hash);

    if ($stmt->execute()) {
      $msg = "<div class='flash success'><i class='fa-solid fa-circle-check'></i> Registered successfully! <a href='login.php'>Login</a></div>";
    } else {
      $msg = "<div class='flash error'><i class='fa-solid fa-triangle-exclamation'></i> Email already used!</div>";
    }
  }
}
?>

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
  :root{
    --bg:#0b1220;
    --card: rgba(255,255,255,0.08);
    --card2: rgba(255,255,255,0.12);
    --text:#e5e7eb;
    --muted:#9ca3af;
    --line: rgba(255,255,255,0.14);

    --brand:#2563eb;
    --brand2:#7c3aed;

    --shadow: 0 30px 80px rgba(0,0,0,.55);
    --radius: 22px;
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
      radial-gradient(900px 520px at 10% 10%, rgba(37,99,235,.38), transparent 60%),
      radial-gradient(760px 520px at 90% 20%, rgba(124,58,237,.38), transparent 55%),
      radial-gradient(760px 520px at 40% 95%, rgba(34,197,94,.18), transparent 55%),
      var(--bg);
    font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial;
    color:var(--text);
    overflow-x:hidden;
  }

  /* floating blobs */
  .blob{
    position:fixed;
    width:520px;height:520px;
    border-radius:999px;
    filter: blur(52px);
    opacity:.24;
    z-index:-1;
    animation: floaty 8s ease-in-out infinite;
    pointer-events:none;
  }
  .b1{ left:-180px; top:-180px; background: rgba(37,99,235,.75); }
  .b2{ right:-200px; top:-150px; background: rgba(124,58,237,.75); animation-delay:-1.4s; }
  .b3{ left:18%; bottom:-240px; background: rgba(34,197,94,.55); animation-delay:-2.8s; }
  @keyframes floaty{
    0%,100%{ transform: translate(0,0) scale(1); }
    50%{ transform: translate(22px,-18px) scale(1.03); }
  }

  /* entrance */
  .page{
    width:100%;
    display:flex;
    justify-content:center;
    animation: in .55s ease both;
  }
  @keyframes in{
    from{ opacity:0; transform: translateY(10px); }
    to{ opacity:1; transform: translateY(0); }
  }

  .auth-wrap{
    width: min(1060px, 100%);
    display:grid;
    grid-template-columns: 1.15fr 1fr;
    gap: 18px;
    align-items: stretch;
  }

  /* Left promo panel */
  .promo{
    border: 1px solid var(--line);
    border-radius: var(--radius);
    background: linear-gradient(135deg, rgba(255,255,255,.10), rgba(255,255,255,.04));
    box-shadow: var(--shadow);
    position:relative;
    overflow:hidden;
    padding: 28px;
    backdrop-filter: blur(12px);
  }
  .promo:before{
    content:"";
    position:absolute;
    inset:-2px;
    background:
      radial-gradient(520px 260px at 20% 20%, rgba(37,99,235,.30), transparent 60%),
      radial-gradient(520px 260px at 85% 35%, rgba(124,58,237,.30), transparent 60%),
      radial-gradient(520px 260px at 45% 92%, rgba(34,197,94,.18), transparent 60%);
    filter: blur(10px);
    opacity:.95;
    pointer-events:none;
  }
  .promo > *{ position:relative; }

  .brand{
    display:flex;
    align-items:center;
    gap:12px;
    margin-bottom: 16px;
  }

  /* ✅ LOGO IMAGE (same size as old badge) */
  .logo-img{
    width:46px;
    height:46px;
    border-radius:16px;
    object-fit:cover;
    background: rgba(255,255,255,.08);
    border: 1px solid rgba(255,255,255,.16);
    box-shadow: 0 16px 34px rgba(37,99,235,.18);
    flex: 0 0 46px;
  }

  .brand h2{
    margin:0;
    font-size: 22px;
    letter-spacing:.2px;
  }
  .brand p{
    margin:2px 0 0;
    color: var(--muted);
    font-size: 13px;
  }

  .promo-title{
    margin: 10px 0 8px;
    font-size: 34px;
    line-height: 1.1;
    letter-spacing:-.3px;
  }
  .promo-sub{
    margin:0 0 18px;
    color: var(--muted);
    font-size: 14px;
    max-width: 58ch;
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
    padding: 12px 12px;
    border: 1px solid rgba(255,255,255,.12);
    background: rgba(0,0,0,.18);
    border-radius: 16px;
    transition: transform .18s ease, box-shadow .18s ease, background .18s ease;
  }
  .feat .item:hover{
    transform: translateY(-2px);
    background: rgba(0,0,0,.24);
    box-shadow: 0 18px 44px rgba(0,0,0,.35);
  }
  .feat i{
    width:38px;height:38px;border-radius:14px;
    display:grid;place-items:center;
    background: rgba(255,255,255,.10);
    border: 1px solid rgba(255,255,255,.14);
    flex: 0 0 38px;
  }
  .feat .t{
    font-weight: 850;
    font-size: 13px;
    margin:0 0 2px;
  }
  .feat .d{
    margin:0;
    color: var(--muted);
    font-size: 12.6px;
    line-height: 1.35;
  }

  /* Right form card */
  .card{
    border: 1px solid var(--line);
    border-radius: var(--radius);
    background: linear-gradient(180deg, rgba(255,255,255,.11), rgba(255,255,255,.06));
    box-shadow: var(--shadow);
    overflow:hidden;
    backdrop-filter: blur(12px);
    position:relative;
  }
  .card:before{
    content:"";
    position:absolute;
    left:-2px; right:-2px; top:-2px;
    height: 90px;
    background: linear-gradient(90deg, rgba(37,99,235,.25), rgba(124,58,237,.25));
    filter: blur(14px);
    opacity:.7;
    pointer-events:none;
  }

  .card-head{
    padding: 22px 22px 10px;
    position:relative;
  }
  .card-head h2{
    margin:0;
    font-size: 24px;
    letter-spacing:.2px;
    display:flex;
    align-items:center;
    gap:10px;
  }
  .card-head h2 i{ color:#c4b5fd; }
  .card-head p{
    margin: 8px 0 0;
    color: var(--muted);
    font-size: 13px;
  }

  .card-body{
    padding: 12px 22px 22px;
    position:relative;
  }

  .field{ margin-top: 12px; }

  .label{
    font-size: 12px;
    color: var(--muted);
    margin-bottom: 6px;
    display:block;
  }

  .input-wrap{ position:relative; }

  .input-wrap i{
    position:absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: rgba(255,255,255,.55);
    pointer-events:none;
  }

  .input{
    width:100%;
    padding: 12px 44px 12px 40px;
    border-radius: 16px;
    border: 1px solid rgba(255,255,255,.14);
    background: rgba(0,0,0,.22);
    color: var(--text);
    outline:none;
    transition: .15s ease;
  }
  .input::placeholder{ color: rgba(229,231,235,.45); }
  .input:focus{
    border-color: rgba(37,99,235,.70);
    box-shadow: 0 0 0 4px rgba(37,99,235,.18);
  }

  .toggle-pass{
    position:absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    width: 36px;
    height: 36px;
    display:grid;
    place-items:center;
    background: rgba(255,255,255,.08);
    border: 1px solid rgba(255,255,255,.14);
    border-radius: 12px;
    color: rgba(255,255,255,.80);
    cursor:pointer;
    z-index: 2;
    transition: transform .12s ease, background .12s ease;
  }
  .toggle-pass:hover{ background: rgba(255,255,255,.12); transform: translateY(-50%) scale(1.03); }
  .toggle-pass:active{ transform: translateY(-50%) scale(.98); }

  .btn{
    width:100%;
    margin-top: 16px;
    padding: 12px 14px;
    border-radius: 16px;
    border:none;
    font-weight: 900;
    letter-spacing:.2px;
    color:white;
    background: linear-gradient(90deg, var(--brand), var(--brand2));
    cursor:pointer;
    box-shadow: 0 18px 44px rgba(37,99,235,.20);
    transition: transform .12s ease, filter .12s ease;
  }
  .btn:hover{ transform: translateY(-1px); filter: brightness(1.05); }
  .btn:active{ transform: translateY(0); }

  .alt{
    margin-top: 14px;
    text-align:center;
    color: var(--muted);
    font-size: 13px;
  }
  .alt a{
    color: #c4b5fd;
    text-decoration:none;
    font-weight: 850;
  }
  .alt a:hover{ text-decoration: underline; }

  .flash{
    margin-bottom:14px;
    padding:12px 12px;
    border-radius:14px;
    font-size:13px;
    display:flex;
    gap:10px;
    align-items:flex-start;
    animation: pop .22s ease both;
  }
  .flash i{ margin-top:2px; }
  @keyframes pop{
    from{ opacity:0; transform: translateY(-6px) scale(.98); }
    to{ opacity:1; transform: translateY(0) scale(1); }
  }

  .flash.success{
    background: rgba(34,197,94,.15);
    border: 1px solid rgba(34,197,94,.40);
    color:#bbf7d0;
  }
  .flash.error{
    background: rgba(239,68,68,.15);
    border: 1px solid rgba(239,68,68,.40);
    color:#fecaca;
  }
  .flash a{
    color:#86efac;
    font-weight:900;
    text-decoration:none;
  }
  .flash a:hover{ text-decoration:underline; }

  @media (max-width: 860px){
    .auth-wrap{ grid-template-columns: 1fr; }
    .promo{ display:none; }
  }
</style>

<div class="blob b1"></div>
<div class="blob b2"></div>
<div class="blob b3"></div>

<div class="page">
  <div class="auth-wrap">

    <section class="promo">
      <div class="brand">
        <!-- ✅ YOUR LOGO IMAGE -->
        <img class="logo-img" src="assets/images/logo.png" alt="Fustal Bajar Logo">
        <div>
          <h2>Fustal Bajar</h2>
          <p>Create your account and enjoy shopping.</p>
        </div>
      </div>

      <h3 class="promo-title">Join the platform 🚀</h3>
      <p class="promo-sub">
        Register to track orders, save your cart, and get a smoother checkout experience.
      </p>

      <div class="feat">
        <div class="item">
          <i class="fa-solid fa-shield-halved"></i>
          <div>
            <p class="t">Secure sign-up</p>
            <p class="d">Passwords are safely hashed before saving.</p>
          </div>
        </div>
        <div class="item">
          <i class="fa-solid fa-bag-shopping"></i>
          <div>
            <p class="t">Save your cart</p>
            <p class="d">Keep items and continue later anytime.</p>
          </div>
        </div>
        <div class="item">
          <i class="fa-solid fa-truck-fast"></i>
          <div>
            <p class="t">Track orders</p>
            <p class="d">View order status from your account.</p>
          </div>
        </div>
      </div>
    </section>

    <section class="card">
      <div class="card-head">
        <h2><i class="fa-solid fa-user-plus"></i> Register</h2>
        <p>Fill your details to create a new account.</p>
      </div>

      <div class="card-body">

        <?= $msg ?>

        <form method="POST" autocomplete="on">
          <div class="field">
            <label class="label" for="name">Full Name</label>
            <div class="input-wrap">
              <i class="fa-solid fa-user"></i>
              <input id="name" class="input" type="text" name="name" placeholder="e.g. Mousam Adhikari" required>
            </div>
          </div>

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
              <input id="password" class="input" type="password" name="password" placeholder="Minimum 6 characters" required minlength="6">
              <button type="button" class="toggle-pass" onclick="togglePassword()" aria-label="Show/Hide password">
                <i id="eye" class="fa-regular fa-eye"></i>
              </button>
            </div>
          </div>

          <button class="btn" type="submit">Register</button>

          <div class="alt">
            Already have an account? <a href="login.php">Login</a>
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
</script>