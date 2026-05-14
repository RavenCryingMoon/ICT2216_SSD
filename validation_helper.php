<?php
function validateEmail($email) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format');
    }
    return htmlspecialchars(strip_tags($email));
}

function validateName($name) {
    if (!preg_match("/^[a-zA-Z\s]{1,50}$/", $name)) {
        throw new Exception('Name must contain only letters and spaces, max 50 characters');
    }
    return htmlspecialchars(strip_tags($name));
}

function validatePhone($phone) {
    if (!preg_match("/^\+?[0-9]{8,15}$/", $phone)) {
        throw new Exception('Invalid phone number format');
    }
    return htmlspecialchars(strip_tags($phone));
}

function validatePassword($password) {
    if (strlen($password) < 8) {
        throw new Exception('Password must be at least 8 characters long');
    }
    if (!preg_match("/[A-Z]/", $password) || 
        !preg_match("/[a-z]/", $password) || 
        !preg_match("/[0-9]/", $password)) {
        throw new Exception('Password must contain at least one uppercase letter, one lowercase letter, and one number');
    }
    return $password;
}

function validateRole($role) {
    $validRoles = ['user', 'admin'];
    if (!in_array(strtolower($role), $validRoles)) {
        throw new Exception('Invalid role');
    }
    return htmlspecialchars(strip_tags($role));
}

function validateId($id) {
    if (!filter_var($id, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]])) {
        throw new Exception('Invalid ID');
    }
    return (int)$id;
}
?>