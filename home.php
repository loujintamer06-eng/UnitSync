<?php
$title = 'UnitSync';

?>
<!DOCTYPE html>
<html lang='en'>
<head>
<meta charset='UTF-8'>
<meta name='viewport' content='width=device-width, initial-scale=1.0'>
<title><?= $title ?></title>
<link rel="stylesheet" href="index.css">
</head>
<body>
<header>
<div class='logo' style="font-family: 'Playfair Display', serif"><b>Unit</b><i>Sync</i></div>
<nav>
<a href='register.php'>Register</a>
<a href='login.php'>Login</a>
<a href='about.php'>About Us</a>
</nav>
</header>
<section class='hero'>
  <div class='hero-box'>
    <h1>Basic knowledge, features and options.</h1>
    <p>Professional conversions with a clean modern experience.</p>
    <div class='search'>
      <input id='searchInput' type='text' placeholder='Search...'>
      <button onclick='runSearch()'>Search</button>
    </div>
  </div>
</section>
<section class='grid'>
</section>
<footer>© <?= date('Y') ?> <?= $title ?></footer>
<script src="index.js"></script>
</body>
</html>
