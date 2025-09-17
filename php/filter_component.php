<?php
// Requires: $conn, $currentCategory
if (!isset($conn) || !isset($currentCategory)) {
    echo "<p style='color: red;'>Filter error: Required variables not set.</p>";
    return;
}

// Get filter values from GET
$searchValue = $_GET['search'] ?? '';
$selectedBrand = $_GET['brand'] ?? 'all';
$sortValue = $_GET['sort'] ?? '';
?>

<form method="GET" action="">
  <input type="hidden" name="category" value="<?php echo htmlspecialchars($currentCategory); ?>">

  <div class="filters">
    <!-- Search Bar -->
    <input type="text" id="searchInput" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($searchValue); ?>" />
    <button type="submit" id="searchButton">Search</button>

    <!-- Brand Dropdown -->
    <select id="brandFilter" name="brand">
      <option value="all">All Brands</option>
      <?php
      $brand_sql = "SELECT DISTINCT b.brandName FROM brand b
                    JOIN product p ON b.brandID = p.brandID
                    JOIN category c ON p.categoryID = c.categoryID
                    WHERE c.categoryName = ?";
      $brand_stmt = $conn->prepare($brand_sql);
      $brand_stmt->bind_param("s", $currentCategory);
      $brand_stmt->execute();
      $brand_result = $brand_stmt->get_result();
      while ($row = $brand_result->fetch_assoc()):
          $selected = ($row['brandName'] === $selectedBrand) ? 'selected' : '';
      ?>
          <option value="<?php echo htmlspecialchars($row['brandName']); ?>" <?php echo $selected; ?>>
              <?php echo htmlspecialchars($row['brandName']); ?>
          </option>
      <?php endwhile; $brand_stmt->close(); ?>
    </select>

    <!-- Sort Dropdown -->
    <select id="sortSelect" name="sort">
      <option value="">Sort by</option>
      <option value="lowToHigh" <?php echo ($sortValue === 'lowToHigh') ? 'selected' : ''; ?>>Price: Low to High</option>
      <option value="highToLow" <?php echo ($sortValue === 'highToLow') ? 'selected' : ''; ?>>Price: High to Low</option>
    </select>

    <button type="submit" id="applyFilters">Apply Filters</button>
  </div>
</form>
