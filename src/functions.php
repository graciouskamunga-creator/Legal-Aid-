<?php
// src/functions.php

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function flash_set($key, $msg) {
  $_SESSION['flash'][$key] = $msg;
}

function flash_get($key) {
  if (isset($_SESSION['flash'][$key])) {
    $msg = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $msg;
  }
  return null;
}

function require_login($roles = []) {
  if (!isset($_SESSION['user_id'])) {
    header('Location: index.php'); exit;
  }
  if ($roles && !in_array($_SESSION['role'], $roles)) {
    header('Location: index.php'); exit;
  }
}

/*function log_action($user_id, $action, $details='') {
  global $pdo;
  $stmt = $pdo->prepare("INSERT INTO logs (user_id, action, details) VALUES (?,?,?)");
  $stmt->execute([$user_id, $action, $details]);
}*/
