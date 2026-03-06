<aside class="sidebar">
  <nav>
    <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
      <i class="fas fa-chart-bar"></i> Dashboard
    </a>
    <a href="all-products.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'all-products.php' ? 'active' : ''; ?>">
      <i class="fas fa-boxes"></i> All Products
    </a>
    <a href="order-list.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'order-list.php' ? 'active' : ''; ?>">
      <i class="fas fa-receipt"></i> Order List
    </a>
  </nav>
</aside>
