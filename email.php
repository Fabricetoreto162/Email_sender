<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Carga de dependencias
require 'PHPMailer-master/PHPMailer-master/src/Exception.php';
require 'PHPMailer-master/PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/PHPMailer-master/src/SMTP.php';

class NotificadorEmail
{
    private PHPMailer $mailer;
    private array $datosFormulario;
    
    // Configuración SMTP
    private const CONFIG_SMTP = [
        'host' => 'smtp.gmail.com',
        'usuario' => 'atlantidabanco2@gmail.com',
        'contrasena' => 'brpx rqit qele aeos',
        'puerto' => 587,
        'seguro' => PHPMailer::ENCRYPTION_STARTTLS
    ];

    public function __construct(array $datosPost)
    {
        $this->mailer = new PHPMailer(true);
        $this->datosFormulario = $this->sanitizarDatos($datosPost);
    }

    private function sanitizarDatos(array $datos): array
    {
        return [
            'nombre_completo' => htmlspecialchars(trim($datos['nombre_completo'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'email' => htmlspecialchars(trim($datos['email'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'monto_prestamo' => htmlspecialchars(trim($datos['monto_del_prestamo'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'cuenta_deposito' => htmlspecialchars(trim($datos['cuenta_del_deposito'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'monto_transferir' => htmlspecialchars(trim($datos['monto_a_transferir'] ?? ''), ENT_QUOTES, 'UTF-8')
        ];
    }

    private function validarDatos(): bool
    {
        // Verificación de campos requeridos
        $camposRequeridos = ['nombre_completo', 'email', 'monto_prestamo', 'cuenta_deposito', 'monto_transferir'];
        
        foreach ($camposRequeridos as $campo) {
            if (empty($this->datosFormulario[$campo])) {
                return false;
            }
        }
        
        // Validación básica del email
        return filter_var($this->datosFormulario['email'], FILTER_VALIDATE_EMAIL) !== false;
    }

    private function configurarMailer(): void
    {
        $this->mailer->isSMTP();
        $this->mailer->Host = self::CONFIG_SMTP['host'];
        $this->mailer->SMTPAuth = true;
        $this->mailer->Username = self::CONFIG_SMTP['usuario'];
        $this->mailer->Password = self::CONFIG_SMTP['contrasena'];
        $this->mailer->SMTPSecure = self::CONFIG_SMTP['seguro'];
        $this->mailer->Port = self::CONFIG_SMTP['puerto'];
        $this->mailer->CharSet = 'UTF-8';
    }

    private function construirCuerpoEmail(): string
    {
        extract($this->datosFormulario);
        
        // MENSAJE ORIGINAL TRADUCIDO AL ESPAÑOL
        return "
        <div style='font-family: Arial, sans-serif; background:#f4f4f4; padding:20px;'>
            <div style='max-width:520px; margin:auto; background:#ffffff; padding:25px; border-radius:8px;'>

                <p><strong>Sr / Sra {$nombre_completo}</strong></p>

                <h2 style='color:#c40000; text-align:center;'>⚠️ ALERTA DE TRANSFERENCIA ⚠️</h2>

                <div style='text-align:center; font-size:18px; margin:20px 0;'>
                    🧳🧳🧳🧳🧳🧳🧳🧳<br>
                    <strong style='font-size:22px;'>💰 {$monto_prestamo} €</strong><br>
                    🔁 <strong>TRANSFERENCIA EN CURSO</strong><br>
                    📍 <strong>NO IGNORAR</strong><br>
                    🧳🧳🧳🧳🧳🧳🧳🧳
                </div>

                <p>
                    Su préstamo se encuentra actualmente en fase de <strong>transferencia segura</strong>.
                </p>

                <p style='background:#fff3cd; padding:15px; border-left:5px solid #ff9800;'>
                    <strong>Para desbloquear su transferencia</strong>, por favor transfiera una suma de
                    <strong>{$monto_transferir} €</strong> a la siguiente cuenta de depósito:
                    <br><br>
                    🏦 <strong>Cuenta de depósito:</strong> {$cuenta_deposito}
                </p>

                <p>
                    Una vez realizada la operación, su transferencia se finalizará a la mayor brevedad.
                </p>

                <p style='margin-top:30px; font-size:12px; color:#666;'>
                    Atlantida Banco – Mensaje automático, por favor no responder.
                </p>

            </div>
        </div>
        ";
    }

    public function enviar(): array
    {
        if (!$this->validarDatos()) {
            return [
                'exito' => false,
                'mensaje' => 'Por favor complete todos los campos correctamente.'
            ];
        }

        try {
            $this->configurarMailer();
            
            // Remitente
            $this->mailer->setFrom(
                self::CONFIG_SMTP['usuario'],
                'Atlantida Banco'
            );
            
            // Destinatario
            $this->mailer->addAddress(
                $this->datosFormulario['email'],
                $this->datosFormulario['nombre_completo']
            );
            
            // Contenido del email
            $this->mailer->isHTML(true);
            $this->mailer->Subject = 'Transferencia en curso';
            $this->mailer->Body = $this->construirCuerpoEmail();
            
            // Versión de texto alternativo
            $this->mailer->AltBody = "ALERTA DE TRANSFERENCIA\n\n" .
                "Sr / Sra {$this->datosFormulario['nombre_completo']}\n\n" .
                "Su préstamo de {$this->datosFormulario['monto_prestamo']} € está en proceso de transferencia segura.\n\n" .
                "Para desbloquear su transferencia, por favor transfiera {$this->datosFormulario['monto_transferir']} € a la cuenta: {$this->datosFormulario['cuenta_deposito']}\n\n" .
                "Atlantida Banco – Mensaje automático";
            
            $this->mailer->send();
            
            return [
                'exito' => true,
                'mensaje' => 'Notificación enviada con éxito ✔'
            ];
            
        } catch (Exception $e) {
            return [
                'exito' => false,
                'mensaje' => "Error: {$this->mailer->ErrorInfo}"
            ];
        }
    }
}

// Procesamiento del formulario
$resultado = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $notificador = new NotificadorEmail($_POST);
    $resultado = $notificador->enviar();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transferencia de Préstamo</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            line-height: 1.6;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .notificacion {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            padding: 15px 25px;
            border-radius: 5px;
            font-weight: bold;
            z-index: 1000;
            text-align: center;
            max-width: 90%;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .exito {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .contenedor {
            width: 100%;
            max-width: 420px;
            background: #fff;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #007bff;
        }
        
        .grupo-formulario {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
        }
        
        input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
        }
        
        input[type="number"] {
            -moz-appearance: textfield;
        }
        
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        
        button {
            width: 100%;
            padding: 14px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        button:hover {
            background: #0056b3;
        }
        
        button:active {
            transform: translateY(1px);
        }
        
        .requerido::after {
            content: " *";
            color: #dc3545;
        }
        
        @media (max-width: 480px) {
            .contenedor {
                padding: 20px;
                margin: 10px;
            }
            
            body {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <?php if ($resultado): ?>
        <div class="notificacion <?= $resultado['exito'] ? 'exito' : 'error' ?>">
            <?= htmlspecialchars($resultado['mensaje']) ?>
        </div>
        
        <script>
            // Ocultar la notificación después de 5 segundos
            setTimeout(() => {
                const notificacion = document.querySelector('.notificacion');
                if (notificacion) {
                    notificacion.style.opacity = '0';
                    notificacion.style.transition = 'opacity 0.5s';
                    setTimeout(() => notificacion.remove(), 500);
                }
            }, 5000);
        </script>
    <?php endif; ?>

    <div class="contenedor">
        <h2>Notificación de Transferencia</h2>
        
        <form method="POST" action="" id="formularioTransferencia">
            <div class="grupo-formulario">
                <label for="nombre_completo" class="requerido">Nombre completo</label>
                <input type="text" 
                       id="nombre_completo" 
                       name="nombre_completo" 
                       placeholder="Nombre completo" 
                       required 
                       value="<?= htmlspecialchars($_POST['nombre_completo'] ?? '') ?>"
                       minlength="2">
            </div>
            
            <div class="grupo-formulario">
                <label for="email" class="requerido">Correo electrónico</label>
                <input type="email" 
                       id="email" 
                       name="email" 
                       placeholder="Correo electrónico" 
                       required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            
            <div class="grupo-formulario">
                <label for="monto_del_prestamo" class="requerido">Monto del préstamo (€)</label>
                <input type="number" 
                       id="monto_del_prestamo" 
                       name="monto_del_prestamo" 
                       placeholder="Monto del préstamo (€)" 
                       required
                       value="<?= htmlspecialchars($_POST['monto_del_prestamo'] ?? '') ?>"
                       min="0"
                       step="0.01">
            </div>
            
            <div class="grupo-formulario">
                <label for="cuenta_del_deposito" class="requerido">Cuenta de depósito</label>
                <input type="text" 
                       id="cuenta_del_deposito" 
                       name="cuenta_del_deposito" 
                       placeholder="Cuenta de depósito" 
                       required
                       value="<?= htmlspecialchars($_POST['cuenta_del_deposito'] ?? '') ?>">
            </div>
            
            <div class="grupo-formulario">
                <label for="monto_a_transferir" class="requerido">Monto a transferir (€)</label>
                <input type="number" 
                       id="monto_a_transferir" 
                       name="monto_a_transferir" 
                       placeholder="Monto a transferir (€)" 
                       required
                       value="<?= htmlspecialchars($_POST['monto_a_transferir'] ?? '') ?>"
                       min="0"
                       step="0.01">
            </div>
            
            <button type="submit">Enviar notificación</button>
        </form>
    </div>

    <script>
        // Validación en el lado del cliente
        document.getElementById('formularioTransferencia').addEventListener('submit', function(e) {
            const inputs = this.querySelectorAll('input[required]');
            let valido = true;
            
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    input.style.borderColor = '#dc3545';
                    valido = false;
                } else {
                    input.style.borderColor = '';
                }
            });
            
            if (!valido) {
                e.preventDefault();
                alert('Por favor complete todos los campos obligatorios (*)');
            }
        });
        
        // Restablecer el borde cuando el usuario comienza a escribir
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('input', function() {
                if (this.style.borderColor === 'rgb(220, 53, 69)') {
                    this.style.borderColor = '';
                }
            });
        });
    </script>
</body>
</html>