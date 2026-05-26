<?php
session_start();
if (isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';
$modo = isset($_GET['modo']) ? $_GET['modo'] : 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    require_once 'includes/db.php';
    $email = trim($_POST['email']);
    $contrasena = trim($_POST['contrasena']);

    $stmt = $conn->prepare('SELECT * FROM usuario WHERE email = ? AND contrasena = ?');
    $stmt->bind_param('ss', $email, $contrasena);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $_SESSION['usuario_id'] = $user['idUsuario'];
        $_SESSION['usuario_nombre'] = $user['primerNombre'] . ' ' . $user['primerApellido'];
        $_SESSION['usuario_rol'] = $user['rol'];
        $_SESSION['usuario_avatar'] = getUsuarioAvatarUrl($conn, (int)$user['idUsuario']);
        header('Location: index.php');
        exit;
    } else {
        $error = 'Correo o contraseña incorrectos.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['recuperar'])) {
    require_once 'includes/db.php';
    $email = trim($_POST['email_recuperar']);
    $cedula = trim($_POST['cedula_recuperar']);
    $nuevaContrasena = trim($_POST['nueva_contrasena']);
    $confirmarContrasena = trim($_POST['confirmar_contrasena']);

    if ($nuevaContrasena !== $confirmarContrasena) {
        $error = 'Las contraseñas no coinciden.';
        $modo = 'recuperar';
    } elseif (strlen($nuevaContrasena) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
        $modo = 'recuperar';
    } else {
        $stmt = $conn->prepare('SELECT * FROM usuario WHERE email = ? AND cedula = ?');
        $stmt->bind_param('ss', $email, $cedula);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            $stmt2 = $conn->prepare('UPDATE usuario SET contrasena = ? WHERE idUsuario = ?');
            $stmt2->bind_param('si', $nuevaContrasena, $user['idUsuario']);
            $stmt2->execute();
            $success = 'Contraseña actualizada correctamente. Ya puedes iniciar sesión.';
            $modo = 'login';
        } else {
            $error = 'No encontramos una cuenta con ese correo y cédula.';
            $modo = 'recuperar';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RutaGo — <?php echo $modo === 'recuperar' ? 'Recuperar contraseña' : 'Iniciar sesión'; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { display: flex; align-items: center; justify-content: center; min-height: 100vh; }

        .login-box {
            background: rgba(10,18,34,0.92);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 20px;
            padding: 2.5rem 2rem;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 30px 80px rgba(0,0,0,0.4);
        }

        .login-logo {
            font-size: 1.8rem;
            font-weight: 800;
            letter-spacing: -1px;
            margin-bottom: 0.2rem;
            color: #fff;
        }

        .login-box h2 {
            margin: 0.3rem 0 0.2rem;
            font-size: 1.4rem;
            color: #f0f0f0;
        }

        .login-box .subtitle {
            color: var(--text-muted, #94a3b8);
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }

        .login-box label {
            display: block;
            margin-bottom: 0.3rem;
            font-size: 0.85rem;
            color: var(--text-muted, #94a3b8);
        }

        .login-box input {
            width: 100%;
            padding: 0.65rem 1rem;
            border-radius: 10px;
            border: 1px solid rgba(255,255,255,0.1);
            background: rgba(255,255,255,0.05);
            color: #f0f0f0;
            font-size: 0.95rem;
            margin-bottom: 1rem;
            box-sizing: border-box;
            outline: none;
            transition: border 0.2s;
        }

        .login-box input:focus { border-color: var(--accent, #60a5fa); }

        .login-btn {
            width: 100%;
            padding: 0.75rem;
            font-size: 0.95rem;
            border-radius: 10px;
            border: none;
            background: linear-gradient(135deg, #60a5fa, #2563eb);
            color: #fff;
            cursor: pointer;
            font-weight: 600;
            transition: opacity 0.2s;
            box-shadow: 0 4px 12px rgba(37,99,235,0.3);
        }

        .login-btn:hover { opacity: 0.9; }

        .error-msg {
            background: rgba(251,113,133,0.12);
            border: 1px solid rgba(251,113,133,0.25);
            color: #fb7185;
            padding: 0.65rem 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            font-size: 0.88rem;
        }

        .success-msg {
            background: rgba(52,211,153,0.12);
            border: 1px solid rgba(52,211,153,0.25);
            color: #34d399;
            padding: 0.65rem 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            font-size: 0.88rem;
        }

        .toggle-link {
            display: block;
            text-align: center;
            margin-top: 1.2rem;
            font-size: 0.85rem;
            color: var(--text-muted, #94a3b8);
        }

        .toggle-link a {
            color: var(--accent, #60a5fa);
            text-decoration: none;
            font-weight: 600;
        }

        .toggle-link a:hover { text-decoration: underline; }

        .divider {
            border: none;
            border-top: 1px solid rgba(255,255,255,0.07);
            margin: 1.2rem 0;
        }

        .hint-text {
            font-size: 0.8rem;
            color: var(--text-muted, #94a3b8);
            margin-bottom: 1rem;
            line-height: 1.5;
            background: rgba(96,165,250,0.08);
            border: 1px solid rgba(96,165,250,0.15);
            border-radius: 8px;
            padding: 0.6rem 0.9rem;
        }

        .roles-grid {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
            margin-bottom: 0.5rem;
        }

        .rol-card {
            flex: 1;
            border-radius: 10px;
            padding: 0.6rem 0.4rem;
            text-align: center;
        }

        .rol-card .rol-icon { font-size: 1.3rem; }
        .rol-card .rol-label { font-size: 0.72rem; font-weight: 600; margin-top: 2px; }

        .rol-admin {
            background: rgba(96,165,250,0.08);
            border: 1px solid rgba(96,165,250,0.2);
        }
        .rol-admin .rol-label { color: #60a5fa; }

        .rol-conductor {
            background: rgba(52,211,153,0.08);
            border: 1px solid rgba(52,211,153,0.2);
        }
        .rol-conductor .rol-label { color: #34d399; }

        .rol-peaton {
            background: rgba(251,191,36,0.08);
            border: 1px solid rgba(251,191,36,0.2);
        }
        .rol-peaton .rol-label { color: #fbbf24; }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="login-logo">🗺️ RutaGo</div>

        <?php if ($modo === 'login'): ?>
            <h2>Iniciar sesión</h2>
            <p class="subtitle">Ingresa tus credenciales para continuar.</p>

            <?php if ($error): ?>
                <div class="error-msg"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="success-msg"><?php echo $success; ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <label>Correo electrónico</label>
                <input type="email" name="email" required autofocus placeholder="tucorreo@ejemplo.com">
                <label>Contraseña</label>
                <input type="password" name="contrasena" required placeholder="••••••••">
                <button class="login-btn" type="submit" name="login">Entrar</button>
            </form>

            <hr class="divider">
            <p style="font-size:0.78rem;color:var(--text-muted);text-align:center;margin-bottom:0.8rem;">Acceso según tu rol</p>
            <div class="roles-grid">
                <div class="rol-card rol-admin">
                    <div class="rol-icon">👑</div>
                    <div class="rol-label">Admin</div>
                </div>
                <div class="rol-card rol-conductor">
                    <div class="rol-icon">🚗</div>
                    <div class="rol-label">Conductor</div>
                </div>
                <div class="rol-card rol-peaton">
                    <div class="rol-icon">🚶</div>
                    <div class="rol-label">Peatón</div>
                </div>
            </div>
            <p style="font-size:0.7rem;color:#475569;text-align:center;margin-top:0.5rem;">El sistema detecta tu rol automáticamente al ingresar.</p>

            <span class="toggle-link">
                ¿Olvidaste tu contraseña? <a href="login.php?modo=recuperar">Recupérala aquí</a>
            </span>

        <?php else: ?>
            <h2>Recuperar contraseña</h2>
            <p class="subtitle">Verifica tu identidad y crea una nueva contraseña.</p>

            <?php if ($error): ?>
                <div class="error-msg"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="hint-text">
                💡 Necesitas el correo y la cédula con los que te registraste para verificar tu identidad.
            </div>

            <form method="POST" action="login.php?modo=recuperar">
                <label>Correo electrónico</label>
                <input type="email" name="email_recuperar" required autofocus placeholder="tucorreo@ejemplo.com">

                <label>Número de cédula</label>
                <input type="text" name="cedula_recuperar" required placeholder="Tu número de cédula">

                <hr class="divider">

                <label>Nueva contraseña</label>
                <input type="password" name="nueva_contrasena" required placeholder="Mínimo 6 caracteres">

                <label>Confirmar nueva contraseña</label>
                <input type="password" name="confirmar_contrasena" required placeholder="Repite la contraseña">

                <button class="login-btn" type="submit" name="recuperar">Actualizar contraseña</button>
            </form>

            <span class="toggle-link">
                ¿Ya recordaste? <a href="login.php">Volver al inicio de sesión</a>
            </span>
        <?php endif; ?>
    </div>
</body>
</html>