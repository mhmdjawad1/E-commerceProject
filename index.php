<?php
header('Content-Type: application/json');
echo json_encode([
  "ok" => true,
  "project" => "E-commerce Project (PHP + PostgreSQL)",
  "routes" => [
    "POST /api/auth/register.php",
    "POST /api/auth/login.php",
    "GET  /api/users/profile.php",
    "GET  /api/categories/list.php",
    "GET  /api/products/list.php?page=&limit=",
    "GET  /api/products/get.php?id=",
    "GET  /api/products/by-category.php?category_id=",
    "GET  /api/products/search.php?q=",
    "POST /api/products/create.php (admin)",
    "PUT  /api/products/update.php?id= (admin)",
    "DELETE /api/products/delete.php?id= (admin)"
  ]
]);
