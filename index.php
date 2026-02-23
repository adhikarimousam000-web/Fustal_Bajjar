<?php
require_once "config/db.php";
include "includes/header.php";

// latest products
$products = $conn->query("SELECT id,name,category,price,discount,stock,image
                          FROM products
                          ORDER BY id DESC
                          LIMIT 8");
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
  :root{
    --bg: #f4f7fb;
    --card:#ffffff;
    --text:#0f172a;
    --muted:#64748b;
    --line:#e5e7eb;

    --brand:#2563eb;   /* blue */
    --brand2:#6d28d9;  /* purple */
    --accent:#22c55e;  /* green */
    --hot:#f43f5e;     /* pink/red */
    --shadow: 0 18px 50px rgba(2,6,23,.08);
  }

  body{background:var(--bg) !important;}
  .container{max-width:1200px;margin:auto;padding:16px;}

  /* subtle page entry animation (human-like) */
  .container{animation: pageIn .35s ease both;}
  @keyframes pageIn{
    from{opacity:0; transform:translateY(6px)}
    to{opacity:1; transform:translateY(0)}
  }

  /* ---------------- BANNER SLIDER ---------------- */
  .banner-slider {
    position: relative;
    width: 100%;

    /* ✅ UPDATED: bigger + responsive height (fits area perfectly) */
    height: clamp(340px, 42vw, 650px);

    overflow: hidden;
    border-radius: 24px;
    margin-bottom: 30px;
    box-shadow: 0 20px 50px rgba(0,0,0,0.18);
    border: 1px solid rgba(255,255,255,0.25);
    background: #0b1220;
  }

  .slides {
    display: flex;
    transition: transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
    height: 100%;
  }

  .slide {
    min-width: 100%;
    height: 100%;
    position: relative;
  }

  .slide img {
    width: 100%;
    height: 100%;

    /* ✅ cover fills the whole banner */
    object-fit: cover;

    /* ✅ better crop positioning */
    object-position: center;

    filter: contrast(1.02) saturate(1.02);
    transition: transform 0.5s ease;
  }

  /* subtle zoom on hover */
  .banner-slider:hover .slide img { transform: scale(1.03); }

  /* overlay */
  .slide-content {
    position: absolute;
    inset: 0;
    display:flex;
    align-items:flex-end;
    justify-content:flex-start;
    padding: 60px 44px;
    background: linear-gradient(90deg, rgba(2,6,23,.72), rgba(2,6,23,.15), rgba(2,6,23,0));
    color: white;
  }

  .slide-box{
    max-width: 520px;
    padding: 16px 16px 14px;
    border-radius: 18px;
    background: rgba(255,255,255,0.10);
    border: 1px solid rgba(255,255,255,0.18);
    backdrop-filter: blur(10px);
    box-shadow: 0 16px 40px rgba(0,0,0,.25);
  }

  .slide-content h2 {
    font-size: 40px;
    margin: 0 0 10px;
    font-weight: 900;
    letter-spacing: -0.6px;
    text-shadow: 0 10px 25px rgba(0,0,0,0.35);
    animation: fadeInUp 0.7s ease both;
  }

  .slide-content p {
    margin: 0;
    font-size: 16px;
    opacity: 0.95;
    line-height: 1.6;
    animation: fadeInUp 0.7s ease .08s both;
  }

  @keyframes fadeInUp {
    from { opacity: 0; transform: translateY(12px); }
    to { opacity: 1; transform: translateY(0); }
  }

  /* arrows */
  .slider-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 54px;
    height: 54px;
    background: rgba(255,255,255,0.18);
    border: 1px solid rgba(255,255,255,0.28);
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 20px;
    transition: all 0.25s ease;
    z-index: 10;
    box-shadow: 0 10px 25px rgba(0,0,0,0.18);
    backdrop-filter: blur(8px);
  }

  .slider-arrow:hover {
    background: rgba(255,255,255,0.30);
    transform: translateY(-50%) scale(1.08);
    box-shadow: 0 14px 35px rgba(0,0,0,0.25);
  }

  .prev { left: 22px; }
  .next { right: 22px; }

  /* dots */
  .dots {
    position: absolute;
    bottom: 18px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 10px;
    z-index: 10;
    padding: 8px 10px;
    border-radius: 999px;
    background: rgba(255,255,255,0.12);
    border: 1px solid rgba(255,255,255,0.20);
    backdrop-filter: blur(10px);
  }

  .dot {
    width: 10px;
    height: 10px;
    border-radius: 999px;
    background: rgba(255,255,255,0.45);
    cursor: pointer;
    transition: all 0.25s ease;
  }

  .dot.active {
    width: 34px;
    background: white;
    box-shadow: 0 0 18px rgba(255,255,255,0.55);
  }

  .dot:hover { background: rgba(255,255,255,0.85); transform: scale(1.1); }

  /* ---------------- SECTION TITLES ---------------- */
  .section-title{
    margin: 18px 0 10px;
    font-size: 18px;
    font-weight: 1000;
    color: var(--text);
    letter-spacing: -0.2px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
  }

  .section-title .hint{
    font-size: 13px;
    color: var(--muted);
    font-weight: 700;
  }

  /* ---------------- CATEGORY CARDS ---------------- */
  .grid{display:grid;gap:14px}
  .cats{grid-template-columns:repeat(5,minmax(0,1fr));margin-top:10px}

  .cat{
    background: var(--card);
    border:1px solid var(--line);
    border-radius:16px;
    padding:14px;
    text-align:left;
    text-decoration:none;
    color: var(--text);
    transition: all 0.25s ease;
    position:relative;
    overflow:hidden;
  }

  .cat:before{
    content:"";
    position:absolute;
    inset:-40px -80px auto auto;
    width:180px;height:180px;border-radius:50%;
    background: radial-gradient(circle at center, rgba(37,99,235,.18), transparent 60%);
    transform: translate(18px,-18px);
  }

  .cat:hover{
    transform: translateY(-4px);
    box-shadow: var(--shadow);
    border-color: rgba(37,99,235,.25);
  }

  .cat b{display:block;font-size:15px;font-weight:1000}
  .cat small{color:var(--muted);font-weight:600}

  .cat .ic{
    width:42px;height:42px;border-radius:14px;
    display:flex;align-items:center;justify-content:center;
    background: #eff6ff;
    color: #1d4ed8;
    border:1px solid rgba(37,99,235,.12);
    margin-bottom:10px;
  }
  .cat:hover .ic{background: linear-gradient(135deg,var(--brand),var(--brand2)); color:#fff; border-color: transparent;}

  /* ---------------- PRODUCTS ---------------- */
  .products{grid-template-columns:repeat(4,minmax(0,1fr));}
  .cardp{
    background:var(--card);
    border:1px solid var(--line);
    border-radius:18px;
    padding:12px;
    transition:all 0.28s ease;
    box-shadow: 0 6px 18px rgba(2,6,23,.03);
    overflow:hidden;
  }
  .cardp:hover{
    transform:translateY(-6px);
    box-shadow: var(--shadow);
    border-color: rgba(99,102,241,.22);
  }

  .thumb{
    width:100%;
    height:170px;
    border-radius:14px;
    border:1px solid #eef2f7;
    background: linear-gradient(135deg, rgba(37,99,235,.10), rgba(109,40,217,.08));
    overflow:hidden;
    display:flex;
    align-items:center;
    justify-content:center;
    position:relative;
  }

  .thumb img{
    width:100%;
    height:100%;
    object-fit:cover;
    transition: transform .4s ease;
  }

  .cardp:hover .thumb img{ transform: scale(1.05); }

  .tag{
    position:absolute;
    top:10px; left:10px;
    padding:6px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:900;
    background: rgba(255,255,255,.92);
    border:1px solid rgba(0,0,0,.05);
    color: var(--text);
  }
  .tag.sale{
    background: rgba(244,63,94,.10);
    color:#9f1239;
    border-color: rgba(244,63,94,.20);
  }

  .muted{color:var(--muted);font-size:13px}
  .price b{font-size:16px}
  .old{color:#94a3b8;text-decoration:line-through;margin-left:6px;font-size:12px}

  .actions{
    margin-top:10px;
    display:flex;
    gap:10px;
  }

  .btn{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    padding:9px 12px;
    border-radius:14px;
    text-decoration:none;
    border:1px solid var(--line);
    font-weight:900;
    font-size:13px;
    transition: all .2s ease;
    background:#fff;
    color: var(--text);
    flex:1;
  }

  .btn.view{
    background: linear-gradient(135deg,var(--brand),var(--brand2));
    color:#fff;
    border-color: transparent;
  }
  .btn.view:hover{transform: translateY(-2px); box-shadow: 0 14px 28px rgba(37,99,235,.22);}

  .btn.more:hover{
    background:#0f172a;
    color:#fff;
    border-color:#0f172a;
    transform: translateY(-2px);
  }

  .note{
    margin-top:22px;
    text-align:center;
    color:var(--muted);
    font-size:13px;
    padding:12px 10px;
  }

  /* Responsive (keep your existing behavior, just adjust banner a bit) */
  @media(max-width:1000px){
    .cats{grid-template-columns:repeat(3,1fr)}
    .products{grid-template-columns:repeat(2,1fr)}
    .banner-slider{height:420px;}
    .slide-content h2{font-size:32px;}
  }
  @media(max-width:768px){
    .banner-slider{height:360px;}
    .slide-content{padding:40px 16px;}
    .slide-content h2{font-size:26px;}
    .slide-content p{font-size:15px;}
    .slider-arrow{width:44px;height:44px;font-size:18px;}
    .prev{left:12px;} .next{right:12px;}
  }
  @media(max-width:520px){
    .cats{grid-template-columns:repeat(2,1fr)}
    .products{grid-template-columns:1fr}
    .banner-slider{height:300px;}
    .slide-content h2{font-size:22px;}
    .slide-box{max-width:100%}
  }
</style>

<div class="container">

  <!-- Banner Slider -->
  <div class="banner-slider" id="bannerSlider">
    <div class="slides" id="slides">

      <div class="slide">
        <img src="assets/images/Banner1.png" alt="Futsal Banner 1">
        <div class="slide-content">
          <div class="slide-box">
            <p>Premium Futsal Gear.</p>
          </div>
        </div>
      </div>

      <div class="slide">
        <img src="assets/images/Banner2.png" alt="Banner2">
        <div class="slide-content">
          <div class="slide-box">
            <p>New Kathmandu Collection.</p>
          </div>
        </div>
      </div>

      <div class="slide">
        <img src="assets/images/Banner3.png" alt="Banner3">
        <div class="slide-content">
          <div class="slide-box">
            <p>Limited Edition.</p>
          </div>
        </div>
      </div>

    </div>

    <button class="slider-arrow prev" onclick="changeSlide(-1)" aria-label="Previous">
      <i class="fas fa-chevron-left"></i>
    </button>
    <button class="slider-arrow next" onclick="changeSlide(1)" aria-label="Next">
      <i class="fas fa-chevron-right"></i>
    </button>

    <div class="dots" id="dots">
      <span class="dot active" onclick="currentSlide(0)"></span>
      <span class="dot" onclick="currentSlide(1)"></span>
      <span class="dot" onclick="currentSlide(2)"></span>
    </div>
  </div>

  <div class="section-title">
    <span>Categories</span>
    <span class="hint">Choose what you want to shop</span>
  </div>

  <div class="grid cats">
    <a class="cat" href="products.php?cat=Shoes">
      <div class="ic"><i class="fa-solid fa-shoe-prints"></i></div>
      <b>Shoes</b><small>Futsal shoes / boots</small>
    </a>

    <a class="cat" href="products.php?cat=Jerseys">
      <div class="ic"><i class="fa-solid fa-shirt"></i></div>
      <b>Jerseys</b><small>Club & national</small>
    </a>

    <a class="cat" href="products.php?cat=Socks">
      <div class="ic"><i class="fa-solid fa-socks"></i></div>
      <b>Socks</b><small>Grip & comfort</small>
    </a>

    <a class="cat" href="products.php?cat=Accessories">
      <div class="ic"><i class="fa-solid fa-futbol"></i></div>
      <b>Accessories</b><small>Balls, guards, gloves</small>
    </a>
  </div>

  <div class="section-title" style="margin-top:22px;">
    <span>New Arrivals</span>
    <span class="hint"><a href="products.php" style="color:var(--brand);text-decoration:none;font-weight:900;">View all →</a></span>
  </div>

  <?php if(!$products || $products->num_rows == 0): ?>
    <p class="muted">No products yet. Admin needs to add products first.</p>
    <p><a class="btn view" style="max-width:220px;" href="products.php"><i class="fa-solid fa-store"></i> Go to Products</a></p>

  <?php else: ?>
    <div class="grid products">
      <?php while($p = $products->fetch_assoc()):
        $final = (float)$p["price"] - (float)$p["discount"];
        if($final < 0) $final = 0;

        $imgPath = "";
        if(!empty($p["image"]) && file_exists("uploads/" . $p["image"])) $imgPath = "uploads/" . $p["image"];

        $hasDiscount = ((float)$p["discount"] > 0);
      ?>
      <div class="cardp">

        <div class="thumb">
          <?php if($hasDiscount): ?>
            <div class="tag sale"><i class="fa-solid fa-bolt"></i> Sale</div>
          <?php else: ?>
            <div class="tag"><i class="fa-solid fa-star"></i> New</div>
          <?php endif; ?>

          <?php if($imgPath): ?>
            <img src="<?= htmlspecialchars($imgPath) ?>" alt="product">
          <?php else: ?>
            <div style="color:#94a3b8;font-weight:900;">
              <i class="fa-regular fa-image"></i> No Image
            </div>
          <?php endif; ?>
        </div>

        <div style="margin-top:10px;">
          <b style="font-size:15px;"><?= htmlspecialchars($p["name"]) ?></b><br>
          <span class="muted"><?= htmlspecialchars($p["category"]) ?></span>
        </div>

        <div class="price" style="margin-top:10px;">
          <b>Rs <?= number_format($final,0) ?></b>
          <?php if($hasDiscount): ?>
            <span class="old">Rs <?= number_format((float)$p["price"],0) ?></span>
          <?php endif; ?>
        </div>

        <div class="muted" style="margin-top:6px;">Stock: <?= (int)$p["stock"] ?></div>

        <div class="actions">
          <a class="btn view" href="product.php?id=<?= (int)$p["id"] ?>">
            <i class="fa-solid fa-eye"></i> View
          </a>
          <a class="btn more" href="products.php">
            <i class="fa-solid fa-store"></i> More
          </a>
        </div>

      </div>
      <?php endwhile; ?>
    </div>
  <?php endif; ?>

  <div class="note">Cash on Delivery available • Delivery across Nepal 🇳🇵</div>
</div>

<script>
let currentSlideIndex = 0;
const dots = document.querySelectorAll('.dot');
const slidesContainer = document.getElementById('slides');
const totalSlides = slidesContainer.children.length;

// Auto slide
let slideInterval = setInterval(() => changeSlide(1), 3500);

function changeSlide(direction) {
  currentSlideIndex += direction;
  if (currentSlideIndex < 0) currentSlideIndex = totalSlides - 1;
  if (currentSlideIndex >= totalSlides) currentSlideIndex = 0;
  update();
  resetInterval();
}

function currentSlide(index) {
  currentSlideIndex = index;
  update();
  resetInterval();
}

function update(){
  slidesContainer.style.transform = `translateX(-${currentSlideIndex * 100}%)`;
  dots.forEach((dot, i) => dot.classList.toggle("active", i === currentSlideIndex));
}

function resetInterval() {
  clearInterval(slideInterval);
  slideInterval = setInterval(() => changeSlide(1), 3500);
}

// Pause on hover
const slider = document.getElementById('bannerSlider');
slider.addEventListener('mouseenter', () => clearInterval(slideInterval));
slider.addEventListener('mouseleave', () => slideInterval = setInterval(() => changeSlide(1), 3500));

// Swipe support
let touchStartX = 0;
let touchEndX = 0;

slider.addEventListener('touchstart', (e) => touchStartX = e.changedTouches[0].screenX);
slider.addEventListener('touchend', (e) => {
  touchEndX = e.changedTouches[0].screenX;
  if (touchEndX < touchStartX - 50) changeSlide(1);
  if (touchEndX > touchStartX + 50) changeSlide(-1);
});

// Keyboard
document.addEventListener('keydown', (e) => {
  if (e.key === 'ArrowLeft') changeSlide(-1);
  if (e.key === 'ArrowRight') changeSlide(1);
});
</script>

<?php include "includes/footer.php"; ?>