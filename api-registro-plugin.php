<?php
/*
Plugin Name: API Registro Usuarios
Description: API para registrar usuarios en WordPress Multisite.
Version: 1.0
Author: Tu Nombre
*/

if (!defined('ABSPATH')) exit;

// Registrar endpoint REST API
add_action('rest_api_init', function () {
    register_rest_route('miapi/v1', '/registrar', [
        'methods' => 'POST',
        'callback' => 'miapi_registrar_usuario',
        'permission_callback' => '__return_true' // Solo para pruebas, en producción debes validar
    ]);

    register_rest_route('miapi/v1', '/login', [
        'methods' => 'POST',
        'callback' => 'miapi_login_usuario',
        'permission_callback' => '__return_true'
    ]);
});

function miapi_registrar_usuario($request) {
    $params = $request->get_json_params();

    $username = sanitize_user($params['username']);
    $email = sanitize_email($params['email']);
    $password = $params['password'];

    if (username_exists($username) || email_exists($email)) {
        return [
            'success' => false,
            'message' => 'El usuario o email ya existe.'
        ];
    }

    // Crear usuario
    $user_id = wp_create_user($username, $password, $email);

    if (is_wp_error($user_id)) {
        return [
            'success' => false,
            'message' => $user_id->get_error_message()
        ];
    }

    // Si es Multisite, asignar el usuario al sitio principal
    if (is_multisite()) {
        add_user_to_blog(get_current_blog_id(), $user_id, 'subscriber');
    }

    return [
        'success' => true,
        'user_id' => $user_id,
        'message' => 'Usuario registrado correctamente.'
    ];
}

function miapi_login_usuario($request) {
    $params = $request->get_json_params();
    $username = sanitize_user($params['username']);
    $password = $params['password'];

    $user = wp_authenticate($username, $password);

    if (is_wp_error($user)) {
        return [
            'success' => false,
            'message' => 'Usuario o contraseña incorrectos.'
        ];
    }

    return [
        'success' => true,
        'user_id' => $user->ID,
        'username' => $user->user_login,
        'email' => $user->user_email,
        // Puedes agregar más datos si lo necesitas
    ];
}
