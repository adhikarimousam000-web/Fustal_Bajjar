<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../config/db.php";

$msg = "";

/* -------------------------
   FETCH CATEGORIES (DB)
-------------------------- */
$catRes = $conn->query("SELECT id, name FROM categories ORDER BY name ASC");
$categories = [];
if ($catRes) {
  while ($c = $catRes->fetch_assoc()) $categories[] = $c;
}

/* -------------------------
   DELETE PRODUCT
-------------------------- */
if (isset($_GET["delete"])) {
  $id = (int)$_GET["delete"];

  // delete image (optional)
  $imgRes = $conn->query("SELECT image FROM products WHERE id=$id");
  if ($imgRes && $imgRes->num_rows > 0) {
    $img = $imgRes->fetch_assoc()["image"];
    if ($img && $img !== "no-image.png") {
      $path = __DIR__ . "/../uploads/" . $img;
      if (file_exists($path)) unlink($path);
    }
  }

  $conn->query("DELETE FROM products WHERE id=$id");
  header("Location:products.php?msg=deleted");
  exit;
}

/* -------------------------
   ADD PRODUCT (modal submit)
-------------------------- */
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "add") {
  $name = trim($_POST["name"] ?? "");
  $category = trim($_POST["category"] ?? "");
  $price = (float)($_POST["price"] ?? 0);
  $discount = (float)($_POST["discount"] ?? 0);
  $stock = (int)($_POST["stock"] ?? 0);

  $sizesArr = $_POST["sizes"] ?? [];
  if (!is_array($sizesArr)) $sizesArr = [];
  $sizesArr = array_values(array_filter(array_map("trim", $sizesArr)));
  $sizes = implode(",", $sizesArr);

  $description = trim($_POST["description"] ?? "");

  if ($name === "" || $category === "" || $price <= 0 || $stock < 0 || $sizes === "") {
    $msg = "<div class='alert error'>Please fill name, category, price, stock and sizes properly.</div>";
  } else {
    $imageName = "no-image.png";

    if (!empty($_FILES["image"]["name"])) {
      $ext = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
      $allowed = ["jpg", "jpeg", "png", "webp"];

      if (in_array($ext, $allowed)) {
        if (!is_dir(__DIR__ . "/../uploads")) mkdir(__DIR__ . "/../uploads", 0777, true);

        $imageName = time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "_", basename($_FILES["image"]["name"]));
        move_uploaded_file($_FILES["image"]["tmp_name"], __DIR__ . "/../uploads/" . $imageName);
      } else {
        $msg = "<div class='alert error'>Only JPG, PNG, WEBP allowed.</div>";
      }
    }

    if ($msg === "") {
      $stmt = $conn->prepare("INSERT INTO products(name,category,price,discount,stock,sizes,description,image)
                              VALUES(?,?,?,?,?,?,?,?)");
      $stmt->bind_param("ssddisss", $name, $category, $price, $discount, $stock, $sizes, $description, $imageName);

      if ($stmt->execute()) {
        header("Location: products.php?msg=added");
        exit;
      } else {
        $msg = "<div class='alert error'>DB Error: " . htmlspecialchars($conn->error) . "</div>";
      }
    }
  }
}

/* -------------------------
   EDIT PRODUCT (modal submit)
-------------------------- */
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "edit") {
  $id = (int)($_POST["id"] ?? 0);
  $name = trim($_POST["name"] ?? "");
  $category = trim($_POST["category"] ?? "");
  $price = (float)($_POST["price"] ?? 0);
  $discount = (float)($_POST["discount"] ?? 0);
  $stock = (int)($_POST["stock"] ?? 0);

  $sizesArr = $_POST["sizes"] ?? [];
  if (!is_array($sizesArr)) $sizesArr = [];
  $sizesArr = array_values(array_filter(array_map("trim", $sizesArr)));
  $sizes = implode(",", $sizesArr);

  $description = trim($_POST["description"] ?? "");

  if ($id <= 0 || $name === "" || $category === "" || $price <= 0 || $stock < 0 || $sizes === "") {
    $msg = "<div class='alert error'>Please fill all fields properly.</div>";
  } else {
    // old image
    $oldImg = "no-image.png";
    $imgRes = $conn->query("SELECT image FROM products WHERE id=$id");
    if ($imgRes && $imgRes->num_rows > 0) $oldImg = $imgRes->fetch_assoc()["image"];

    $imageName = $oldImg;

    // new image
    if (!empty($_FILES["image"]["name"])) {
      $ext = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
      $allowed = ["jpg", "jpeg", "png", "webp"];

      if (in_array($ext, $allowed)) {
        if (!is_dir(__DIR__ . "/../uploads")) mkdir(__DIR__ . "/../uploads", 0777, true);

        $imageName = time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "_", basename($_FILES["image"]["name"]));
        move_uploaded_file($_FILES["image"]["tmp_name"], __DIR__ . "/../uploads/" . $imageName);

        // delete old
        if ($oldImg && $oldImg !== "no-image.png") {
          $path = __DIR__ . "/../uploads/" . $oldImg;
          if (file_exists($path)) unlink($path);
        }
      } else {
        $msg = "<div class='alert error'>Only JPG, PNG, WEBP allowed.</div>";
      }
    }

    if ($msg === "") {
      $stmt = $conn->prepare("UPDATE products
                              SET name=?, category=?, price=?, discount=?, stock=?, sizes=?, description=?, image=?
                              WHERE id=?");
      $stmt->bind_param("ssddisssi", $name, $category, $price, $discount, $stock, $sizes, $description, $imageName, $id);

      if ($stmt->execute()) {
        header("Location: products.php?msg=updated");
        exit;
      } else {
        $msg = "<div class='alert error'>DB Error: " . htmlspecialchars($conn->error) . "</div>";
      }
    }
  }
}

/* -------------------------
   FLASH MSG
-------------------------- */
if (isset($_GET["msg"])) {
  if ($_GET["msg"] === "added")   $msg = "<div class='alert ok'>Product added ✅</div>";
  if ($_GET["msg"] === "updated") $msg = "<div class='alert ok'>Product updated ✅</div>";
  if ($_GET["msg"] === "deleted") $msg = "<div class='alert ok'>Product deleted ✅</div>";
}

/* -------------------------
   FETCH PRODUCTS
-------------------------- */
$products = $conn->query("SELECT * FROM products ORDER BY id DESC");

/* -------------------------
   ✅ IMPORTANT: include header after redirects
-------------------------- */
?>

<style>
  .wrap{max-width:1100px;margin:auto;padding:16px;}
  .topbar{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
  .btnx{display:inline-flex;align-items:center;gap:8px;padding:10px 12px;border-radius:12px;border:1px solid #e5e7eb;background:#111827;color:#fff;text-decoration:none;cursor:pointer;transition:.15s}
  .btnx:hover{transform:translateY(-1px);opacity:.95}
  .alert{padding:10px 12px;border-radius:12px;margin:12px 0;border:1px solid #e5e7eb}
  .alert.ok{background:#ecfdf5;border-color:#bbf7d0;color:#065f46}
  .alert.error{background:#fff1f2;border-color:#fecdd3;color:#9f1239}
  table{width:100%;border-collapse:collapse;background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden}
  th,td{padding:12px;border-bottom:1px solid #f1f5f9;text-align:left;font-size:14px;vertical-align:middle}
  th{background:#f8fafc;color:#334155}
  tr:hover td{background:#fafafa}
  .muted{color:#64748b;font-size:13px}
  .pill{display:inline-block;padding:4px 10px;border-radius:999px;border:1px solid #e5e7eb;font-size:12px;background:#fff}
  .thumb{width:44px;height:44px;border-radius:10px;border:1px solid #eee;object-fit:cover}
  .actions{display:flex;gap:10px}
  .iconbtn{border:none;background:transparent;cursor:pointer;font-size:18px;transition:.15s}
  .iconbtn:hover{transform:scale(1.08)}
  .iconbtn.red{color:#dc2626}
  .iconbtn.blue{color:#2563eb}

  /* Modal */
  .modalBack{position:fixed;inset:0;background:rgba(0,0,0,.55);display:none;align-items:center;justify-content:center;padding:20px;z-index:9999}
  .modal{width:560px;max-width:100%;background:#fff;border-radius:16px;padding:16px;border:1px solid #e5e7eb}
  .modalTop{display:flex;justify-content:space-between;align-items:center}
  .modalTop h3{margin:0}
  .close{border:none;background:#f1f5f9;border-radius:10px;padding:8px 10px;cursor:pointer}
  .row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .input{width:100%;padding:11px;border:1px solid #e5e7eb;border-radius:12px;box-sizing:border-box}
  textarea.input{min-height:90px;resize:vertical}
  .saveBtn{width:100%;margin-top:12px;padding:11px;border:none;border-radius:12px;background:#22c55e;color:#0b1220;font-weight:900;cursor:pointer}
  .sizeBox{display:flex;flex-wrap:wrap;gap:10px;margin-top:6px}
  .chk{display:inline-flex;align-items:center;gap:8px;border:1px solid #e5e7eb;border-radius:999px;padding:8px 10px;background:#fff;cursor:pointer;font-size:13px}
  .chk input{transform:scale(1.1)}
  @media(max-width:650px){.row{grid-template-columns:1fr}}
</style>

<div class="wrap">
  <div class="topbar">
    <div>
      <h2 style="margin:0;">Products</h2>
      <div class="muted">Manage your product list (Add / Edit / Delete)</div>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <a class="btnx" href="categories.php">📌 Manage Categories</a>
      <button class="btnx" onclick="openAddModal()">➕ Add Product</button>
    </div>
  </div>

  <?= $msg ?>

  <div style="margin-top:12px;">
    <table>
      <thead>
        <tr>
          <th>Image</th>
          <th>Name</th>
          <th>Category</th>
          <th>Price</th>
          <th>Stock</th>
          <th>Sizes</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if($products && $products->num_rows > 0): ?>
        <?php while($p = $products->fetch_assoc()): ?>
          <tr>
            <td>
              <?php if(!empty($p["image"]) && $p["image"] !== "no-image.png"): ?>
                <img class="thumb" src="../uploads/<?= htmlspecialchars($p["image"]) ?>" alt="">
              <?php else: ?>
                <div class="thumb" style="display:flex;align-items:center;justify-content:center;color:#94a3b8;">—</div>
              <?php endif; ?>
            </td>
            <td>
              <b><?= htmlspecialchars($p["name"]) ?></b><br>
              <span class="muted">ID: <?= (int)$p["id"] ?></span>
            </td>
            <td><span class="pill"><?= htmlspecialchars($p["category"]) ?></span></td>
            <td>
              <?php
                $final = (float)$p["price"] - (float)$p["discount"];
                if($final < 0) $final = 0;
              ?>
              Rs <?= number_format($final, 0) ?><br>
              <?php if((float)$p["discount"] > 0): ?>
                <span class="muted">(-<?= number_format((float)$p["discount"],0) ?>)</span>
              <?php endif; ?>
            </td>
            <td><?= (int)$p["stock"] ?></td>
            <td class="muted"><?= htmlspecialchars($p["sizes"]) ?></td>
            <td>
              <div class="actions">
                <button class="iconbtn blue" title="Edit"
                  onclick='openEditModal(<?= json_encode([
                    "id"=>$p["id"],
                    "name"=>$p["name"],
                    "category"=>$p["category"],
                    "price"=>$p["price"],
                    "discount"=>$p["discount"],
                    "stock"=>$p["stock"],
                    "sizes"=>$p["sizes"],
                    "description"=>$p["description"] ?? ""
                  ]) ?>)'>✏️</button>

                <a class="iconbtn red" title="Delete"
                   href="?delete=<?= (int)$p["id"] ?>"
                   onclick="return confirm('Delete this product?')"
                   style="text-decoration:none;">🗑️</a>
              </div>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="7" class="muted">No products yet. Click “Add Product”.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ADD MODAL -->
<div class="modalBack" id="addBack">
  <div class="modal">
    <div class="modalTop">
      <h3>Add Product</h3>
      <button class="close" onclick="closeAddModal()">✕</button>
    </div>

    <?php if(empty($categories)): ?>
      <div class="alert error">No categories found. Create categories first in <b>Manage Categories</b>.</div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="add">

      <div class="row" style="margin-top:12px;">
        <div>
          <label class="muted">Name</label>
          <input class="input" name="name" required>
        </div>
        <div>
          <label class="muted">Category</label>
          <select class="input" name="category" id="a_category" required onchange="renderSizes('add')">
            <option value="">-- Select Category --</option>
            <?php foreach($categories as $c): ?>
              <option value="<?= htmlspecialchars($c["name"]) ?>"><?= htmlspecialchars($c["name"]) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="row" style="margin-top:12px;">
        <div>
          <label class="muted">Price</label>
          <input class="input" type="number" name="price" min="1" required>
        </div>
        <div>
          <label class="muted">Discount</label>
          <input class="input" type="number" name="discount" min="0" value="0">
        </div>
      </div>

      <div class="row" style="margin-top:12px;">
        <div>
          <label class="muted">Stock</label>
          <input class="input" type="number" name="stock" min="0" required>
        </div>

        <div>
          <label class="muted">Sizes (select multiple)</label>
          <div class="sizeBox" id="a_sizes_box"></div>
        </div>
      </div>

      <div style="margin-top:12px;">
        <label class="muted">Description</label>
        <textarea class="input" name="description"></textarea>
      </div>

      <div style="margin-top:12px;">
        <label class="muted">Image</label>
        <input class="input" type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
      </div>

      <button class="saveBtn" type="submit">Save Product</button>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modalBack" id="editBack">
  <div class="modal">
    <div class="modalTop">
      <h3>Edit Product</h3>
      <button class="close" onclick="closeEditModal()">✕</button>
    </div>

    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="e_id">

      <div class="row" style="margin-top:12px;">
        <div>
          <label class="muted">Name</label>
          <input class="input" name="name" id="e_name" required>
        </div>
        <div>
          <label class="muted">Category</label>
          <select class="input" name="category" id="e_category" required onchange="renderSizes('edit')">
            <option value="">-- Select Category --</option>
            <?php foreach($categories as $c): ?>
              <option value="<?= htmlspecialchars($c["name"]) ?>"><?= htmlspecialchars($c["name"]) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="row" style="margin-top:12px;">
        <div>
          <label class="muted">Price</label>
          <input class="input" type="number" name="price" id="e_price" min="1" required>
        </div>
        <div>
          <label class="muted">Discount</label>
          <input class="input" type="number" name="discount" id="e_discount" min="0">
        </div>
      </div>

      <div class="row" style="margin-top:12px;">
        <div>
          <label class="muted">Stock</label>
          <input class="input" type="number" name="stock" id="e_stock" min="0" required>
        </div>
        <div>
          <label class="muted">Sizes (select multiple)</label>
          <div class="sizeBox" id="e_sizes_box"></div>
        </div>
      </div>

      <div style="margin-top:12px;">
        <label class="muted">Description</label>
        <textarea class="input" name="description" id="e_description"></textarea>
      </div>

      <div style="margin-top:12px;">
        <label class="muted">Replace Image (optional)</label>
        <input class="input" type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
      </div>

      <button class="saveBtn" type="submit">Update Product</button>
    </form>
  </div>
</div>

<script>
  const addBack  = document.getElementById("addBack");
  const editBack = document.getElementById("editBack");

  function sizesForCategory(cat){
    cat = (cat || "").toLowerCase().trim();
    if(cat === "shoes" || cat === "shoe" || cat === "boots") return ["39","40","41","42","43","44","45"];
    if(cat === "jerseys" || cat === "jersey") return ["S","M","L","XL","XXL"];
    return ["S","M","L","XL","XXL","39","40","41","42","43","44","45"];
  }

  function renderSizes(mode, selectedCsv=""){
    const catEl = document.getElementById(mode === "add" ? "a_category" : "e_category");
    const box   = document.getElementById(mode === "add" ? "a_sizes_box" : "e_sizes_box");
    const cat   = catEl.value || "";

    const opts = sizesForCategory(cat);
    const selected = (selectedCsv || "").split(",").map(s => s.trim()).filter(Boolean);

    box.innerHTML = "";
    opts.forEach(sz => {
      const id = mode + "_sz_" + sz;
      const checked = selected.includes(sz) ? "checked" : "";

      box.insertAdjacentHTML("beforeend", `
        <label class="chk" for="${id}">
          <input ${checked} id="${id}" type="checkbox" name="sizes[]" value="${sz}">
          <span>${sz}</span>
        </label>
      `);
    });
  }

  function openAddModal(){
    addBack.style.display = "flex";
    renderSizes("add", "");
  }
  function closeAddModal(){ addBack.style.display = "none"; }

  function openEditModal(p){
    document.getElementById("e_id").value = p.id;
    document.getElementById("e_name").value = p.name;
    document.getElementById("e_category").value = p.category;
    document.getElementById("e_price").value = p.price;
    document.getElementById("e_discount").value = p.discount;
    document.getElementById("e_stock").value = p.stock;
    document.getElementById("e_description").value = p.description || "";

    editBack.style.display = "flex";
    renderSizes("edit", p.sizes || "");
  }
  function closeEditModal(){ editBack.style.display = "none"; }

  addBack.addEventListener("click", (e)=>{ if(e.target === addBack) closeAddModal(); });
  editBack.addEventListener("click", (e)=>{ if(e.target === editBack) closeEditModal(); });
</script>

<?php include __DIR__ . "/../includes/footer.php"; ?>