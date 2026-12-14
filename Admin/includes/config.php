<?php 
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'];
}

$lang = isset($_SESSION['lang']) ? $_SESSION['lang'] : 'ar';
$lang_file = "languages/{$lang}.php";

if (file_exists($lang_file)) {
    $translations = include($lang_file);
} else {
    $translations = include('languages/en.php');
}
?>