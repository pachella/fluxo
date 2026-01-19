<?php
session_start();
require_once("../core/db.php");

$message = "";
$messageType = "";
$step = "code"; // code ou password
$email = isset($_SESSION['reset_email']) ? $_SESSION['reset_email'] : '';

if (empty($email)) {
    header("Location: forgot.php");
    exit;
}

// Processar verificação do código
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['code'])) {
    $code = trim($_POST['code']);

    if (empty($code)) {
        $message = "Por favor, digite o código.";
        $messageType = "error";
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT email, expires_at
                FROM password_resets
                WHERE email = :email AND code = :code
                LIMIT 1
            ");
            $stmt->execute([
                ':email' => $email,
                ':code' => $code
            ]);
            $reset = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($reset) {
                if (strtotime($reset['expires_at']) > time()) {
                    $_SESSION['reset_code_verified'] = true;
                    $step = "password";
                } else {
                    $message = "Este código expirou. Solicite um novo código.";
                    $messageType = "error";
                }
            } else {
                $message = "Código inválido. Verifique e tente novamente.";
                $messageType = "error";
            }
        } catch (PDOException $e) {
            error_log("Erro ao verificar código: " . $e->getMessage());
            $message = "Erro ao processar sua solicitação.";
            $messageType = "error";
        }
    }
}

// Processar nova senha
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['password']) && isset($_SESSION['reset_code_verified'])) {
    $password = trim($_POST['password']);
    $confirmPassword = trim($_POST['confirm_password']);

    if (empty($password) || empty($confirmPassword)) {
        $message = "Por favor, preencha todos os campos.";
        $messageType = "error";
        $step = "password";
    } elseif (strlen($password) < 6) {
        $message = "A senha deve ter no mínimo 6 caracteres.";
        $messageType = "error";
        $step = "password";
    } elseif ($password !== $confirmPassword) {
        $message = "As senhas não coincidem.";
        $messageType = "error";
        $step = "password";
    } else {
        try {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $updateStmt = $pdo->prepare("UPDATE users SET password = :password WHERE email = :email");
            $updateStmt->execute([
                ':password' => $hashedPassword,
                ':email' => $email
            ]);

            $deleteStmt = $pdo->prepare("DELETE FROM password_resets WHERE email = :email");
            $deleteStmt->execute([':email' => $email]);

            unset($_SESSION['reset_email']);
            unset($_SESSION['reset_code_verified']);

            $message = "Senha redefinida com sucesso! Você pode fazer login agora.";
            $messageType = "success";
            $step = "success";

        } catch (PDOException $e) {
            error_log("Erro ao redefinir senha: " . $e->getMessage());
            $message = "Erro ao redefinir senha. Tente novamente.";
            $messageType = "error";
            $step = "password";
        }
    }
} elseif (isset($_SESSION['reset_code_verified'])) {
    $step = "password";
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Redefinir Senha | Fluxo365</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.14/dist/full.min.css" rel="stylesheet" type="text/css" />
  <script src="https://unpkg.com/feather-icons"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      daisyui: {
        themes: ["light", "dark"],
      }
    }
  </script>

  <!-- Customizações DaisyUI -->
  <style>
    .btn {
      border-radius: 8px !important;
    }
    .input {
      border-radius: 8px !important;
    }
    .card {
      border-radius: 8px !important;
    }
    .alert {
      border-radius: 8px !important;
    }

    /* Logo branco no tema escuro */
    .dark .logo-fluxo {
      filter: brightness(0) invert(1);
    }

    /* Toggle de tema fixo no canto superior direito */
    #theme-toggle-fixed {
      position: fixed;
      top: 15px;
      right: 15px;
      z-index: 9999;
    }
  </style>

  <!-- Dark Mode Script -->
  <script>
    (function() {
      const theme = localStorage.getItem('theme') || 'light';
      document.documentElement.setAttribute('data-theme', theme);
      if (theme === 'dark') {
        document.documentElement.classList.add('dark');
      }
    })();
  </script>
</head>
<body class="bg-base-200 flex items-center justify-center min-h-screen py-8 px-4">

  <!-- Theme Toggle - Fixo no canto superior direito -->
  <div id="theme-toggle-fixed">
    <label class="swap swap-rotate btn btn-ghost btn-circle btn-lg">
      <input type="checkbox" id="theme-toggle-auth" class="theme-controller" />
      <svg class="swap-off fill-current w-6 h-6" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M5.64,17l-.71.71a1,1,0,0,0,0,1.41,1,1,0,0,0,1.41,0l.71-.71A1,1,0,0,0,5.64,17ZM5,12a1,1,0,0,0-1-1H3a1,1,0,0,0,0,2H4A1,1,0,0,0,5,12Zm7-7a1,1,0,0,0,1-1V3a1,1,0,0,0-2,0V4A1,1,0,0,0,12,5ZM5.64,7.05a1,1,0,0,0,.7.29,1,1,0,0,0,.71-.29,1,1,0,0,0,0-1.41l-.71-.71A1,1,0,0,0,4.93,6.34Zm12,.29a1,1,0,0,0,.7-.29l.71-.71a1,1,0,1,0-1.41-1.41L17,5.64a1,1,0,0,0,0,1.41A1,1,0,0,0,17.66,7.34ZM21,11H20a1,1,0,0,0,0,2h1a1,1,0,0,0,0-2Zm-9,8a1,1,0,0,0-1,1v1a1,1,0,0,0,2,0V20A1,1,0,0,0,12,19ZM18.36,17A1,1,0,0,0,17,18.36l.71.71a1,1,0,0,0,1.41,0,1,1,0,0,0,0-1.41ZM12,6.5A5.5,5.5,0,1,0,17.5,12,5.51,5.51,0,0,0,12,6.5Zm0,9A3.5,3.5,0,1,1,15.5,12,3.5,3.5,0,0,1,12,15.5Z"/></svg>
      <svg class="swap-on fill-current w-6 h-6" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M21.64,13a1,1,0,0,0-1.05-.14,8.05,8.05,0,0,1-3.37.73A8.15,8.15,0,0,1,9.08,5.49a8.59,8.59,0,0,1,.25-2A1,1,0,0,0,8,2.36,10.14,10.14,0,1,0,22,14.05,1,1,0,0,0,21.64,13Zm-9.5,6.69A8.14,8.14,0,0,1,7.08,5.22v.27A10.15,10.15,0,0,0,17.22,15.63a9.79,9.79,0,0,0,2.1-.22A8.11,8.11,0,0,1,12.14,19.73Z"/></svg>
    </label>
  </div>

  <div class="w-full max-w-md">
    <!-- Logo -->
    <div class="text-center mb-8">
      <img src="https://fluxo365.com/wp-content/uploads/2026/01/logo_fluxo.svg" alt="Fluxo365" class="h-10 mx-auto logo-fluxo">
    </div>

    <div class="card bg-base-100 shadow-xl">
      <div class="card-body">
        <h1 class="card-title text-2xl mb-1">
          <?php
          if ($step === 'code') {
              echo 'Verificar código';
          } elseif ($step === 'password') {
              echo 'Nova senha';
          } else {
              echo 'Senha redefinida';
          }
          ?>
        </h1>
        <p class="text-sm opacity-60 mb-6">
          <?php
          if ($step === 'code') {
              echo 'Digite o código de 6 dígitos enviado para<br><strong>' . htmlspecialchars($email) . '</strong>';
          } elseif ($step === 'password') {
              echo 'Crie uma nova senha segura para sua conta';
          } else {
              echo 'Sua senha foi redefinida com sucesso!';
          }
          ?>
        </p>

        <?php if (!empty($message)): ?>
          <div class="<?php echo $messageType === 'success' ? 'alert alert-success' : 'alert alert-error'; ?> mb-6">
            <i data-feather="<?php echo $messageType === 'success' ? 'check-circle' : 'alert-circle'; ?>" class="w-4 h-4"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
          </div>
        <?php endif; ?>

        <?php if ($step === 'code'): ?>
          <form method="POST" action="" class="space-y-4">
            <div class="mb-4">
              <label for="code" class="block text-sm font-medium mb-2 text-center">Código de Verificação</label>
              <input type="text" id="code" name="code" required maxlength="6" pattern="[0-9]{6}"
                class="input input-bordered w-full text-center text-2xl tracking-widest font-bold py-4"
                placeholder="000000">
              <p class="text-xs opacity-60 text-center mt-2">Digite os 6 dígitos recebidos por e-mail</p>
            </div>

            <button type="submit" class="btn btn-primary w-full">Verificar código</button>

            <div class="text-center text-sm">
              Não recebeu o código?
              <a href="forgot.php" class="link link-primary font-medium">
                Solicitar novo código
              </a>
            </div>
          </form>

        <?php elseif ($step === 'password'): ?>
          <form method="POST" action="" class="space-y-4">
            <!-- Nova Senha -->
            <label class="input input-bordered flex items-center gap-2">
              <i data-feather="lock" class="w-5 h-5 opacity-60"></i>
              <input
                type="password"
                id="password"
                name="password"
                required
                placeholder="Nova senha (mínimo 6 caracteres)"
                class="grow">
            </label>

            <!-- Confirmar Senha -->
            <label class="input input-bordered flex items-center gap-2">
              <i data-feather="lock" class="w-5 h-5 opacity-60"></i>
              <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                required
                placeholder="Confirmar nova senha"
                class="grow">
            </label>

            <!-- Botão Submit -->
            <button type="submit" class="btn btn-primary w-full">Redefinir senha</button>

            <!-- Link para Login -->
            <div class="text-center text-sm">
              Lembrou a senha?
              <a href="login.php" class="link link-primary font-medium">
                Fazer login
              </a>
            </div>
          </form>

        <?php else: ?>
          <div class="text-center">
            <div class="mb-6">
              <i data-feather="check-circle" class="w-16 h-16 text-success mx-auto"></i>
            </div>
            <a href="login.php" class="btn btn-primary w-full">
              Fazer login
            </a>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Footer -->
    <p class="text-center text-xs opacity-50 mt-8">
      © 2025 Fluxo365. Todos os direitos reservados.
    </p>
  </div>

  <script>
    // Renderizar ícones do Feather
    feather.replace();

    // Theme toggle
    document.addEventListener('DOMContentLoaded', () => {
      const themeToggle = document.getElementById('theme-toggle-auth');
      if (themeToggle) {
        const html = document.documentElement;
        const currentTheme = localStorage.getItem('theme') || 'light';

        // Sincronizar estado inicial do checkbox
        themeToggle.checked = (currentTheme === 'dark');

        // Handler do toggle
        themeToggle.addEventListener('change', () => {
          if (themeToggle.checked) {
            html.classList.add('dark');
            html.setAttribute('data-theme', 'dark');
            localStorage.setItem('theme', 'dark');
          } else {
            html.classList.remove('dark');
            html.setAttribute('data-theme', 'light');
            localStorage.setItem('theme', 'light');
          }

          // Re-renderizar ícones do Feather
          if (typeof feather !== 'undefined') {
            feather.replace();
          }
        });
      }
    });
  </script>
</body>
</html>