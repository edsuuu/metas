<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Bem-vindo ao Everest</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&display=swap');
        body {
            font-family: 'Manrope', sans-serif;
            background-color: #f4f6f3;
            color: #0f1a15;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
        }
    </style>
</head>
<body style="background-color: #f4f6f3; color: #0f1a15; font-family: 'Manrope', sans-serif; margin: 0; padding: 0; min-height: 100vh;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f4f6f3; width: 100%;">
        <tr>
            <td align="center" style="padding: 32px 16px;">
                <!-- Main Container -->
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 32px; overflow: hidden; border: 1px solid #d5dfd9; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);">
                    
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #10221a 0%, #0a1510 100%); padding: 40px; text-align: center;">
                            <!-- Logo Area -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td align="center" style="padding-bottom: 32px;">
                                        <div style="display: inline-flex; align-items: center; justify-content: center;">
                                            <div style="width: 32px; height: 32px; color: #13ec92; display: inline-block; vertical-align: middle; margin-right: 8px;">
                                                <svg fill="currentColor" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg" width="32" height="32">
                                                    <path clip-rule="evenodd" d="M24 4H42V17.3333V30.6667H24V44H6V30.6667V17.3333H24V44Z" fill-rule="evenodd"></path>
                                                </svg>
                                            </div>
                                            <span style="color: #ffffff; font-size: 20px; font-weight: 700; letter-spacing: -0.025em; display: inline-block; vertical-align: middle;">Everest</span>
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Title -->
                            <h1 style="color: #ffffff; font-size: 30px; font-weight: 900; letter-spacing: -0.025em; line-height: 1.2; margin: 0;">
                                Bem-vindo ao topo, {{ $user->nickname ?? $user->name }}!
                            </h1>
                        </td>
                    </tr>

                    <!-- Content Body -->
                    <tr>
                        <td style="padding: 32px 48px; text-align: center;">
                            <p style="font-size: 18px; color: #55635c; margin-bottom: 32px; line-height: 1.6;">
                                A jornada para suas maiores conquistas começa hoje. Estamos empolgados em ter você conosco nesta escalada rumo às suas metas pessoais!
                            </p>

                            <!-- Steps Section -->
                            <div style="text-align: left; margin-bottom: 40px;">
                                <h3 style="font-size: 14px; font-weight: 900; color: #55635c; margin-bottom: 16px;">Primeiros passos</h3>
                                
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                    <tr>
                                        <td valign="top" style="width: 40px; padding-bottom: 24px;">
                                            <div style="width: 40px; height: 40px; background-color: #f4f6f3; border: 1px solid #d5dfd9; border-radius: 50%; text-align: center; line-height: 40px;">
                                                <span style="color: #047a4a; font-weight: 700;">1</span>
                                            </div>
                                        </td>
                                        <td style="padding-left: 16px; padding-bottom: 24px;">
                                            <h4 style="font-weight: 700; color: #0f1a15; margin: 0 0 4px 0;">Crie sua primeira meta</h4>
                                            <p style="font-size: 14px; color: #55635c; margin: 0;">Defina o que você quer alcançar e dê o primeiro passo.</p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td valign="top" style="width: 40px; padding-bottom: 24px;">
                                            <div style="width: 40px; height: 40px; background-color: #f4f6f3; border: 1px solid #d5dfd9; border-radius: 50%; text-align: center; line-height: 40px;">
                                                <span style="color: #047a4a; font-weight: 700;">2</span>
                                            </div>
                                        </td>
                                        <td style="padding-left: 16px; padding-bottom: 24px;">
                                            <h4 style="font-weight: 700; color: #0f1a15; margin: 0 0 4px 0;">Ative sua ofensiva</h4>
                                            <p style="font-size: 14px; color: #55635c; margin: 0;">Mantenha a constância e não deixe a chama apagar.</p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td valign="top" style="width: 40px;">
                                            <div style="width: 40px; height: 40px; background-color: #f4f6f3; border: 1px solid #d5dfd9; border-radius: 50%; text-align: center; line-height: 40px;">
                                                <span style="color: #047a4a; font-weight: 700;">3</span>
                                            </div>
                                        </td>
                                        <td style="padding-left: 16px;">
                                            <h4 style="font-weight: 700; color: #0f1a15; margin: 0 0 4px 0;">Veja o ranking</h4>
                                            <p style="font-size: 14px; color: #55635c; margin: 0;">Adicione amigos e compare o XP de vocês.</p>
                                        </td>
                                    </tr>
                                </table>
                            </div>

                            <!-- CTA Button -->
                            <a href="{{ route('dashboard') }}" style="display: inline-block; width: 100%; box-sizing: border-box; background-color: #13ec92; color: #0f1a15; font-size: 18px; font-weight: 900; text-align: center; text-decoration: none; padding: 16px 32px; border-radius: 9999px; box-shadow: 0 10px 15px -3px rgba(19, 236, 146, 0.2); margin-bottom: 32px; border: none;">
                                Começar agora
                            </a>

                            <!-- Footer Links -->
                            <div style="border-top: 1px solid #d5dfd9; padding-top: 32px;">
                                <p style="font-size: 12px; color: #55635c; margin: 0 0 8px 0;">Se você tiver alguma dúvida, fale com o suporte.</p>
                                <a href="{{ route('support.index') }}" style="font-size: 12px; font-weight: 700; color: #047a4a; text-decoration: none;">Visitar Central de Ajuda</a>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f9fafb; padding: 24px; text-align: center; border-top: 1px solid #d5dfd9;">
                            <p style="font-size: 12px; color: #55635c; line-height: 1.6; margin: 0;">
                                Você recebeu este e-mail porque se inscreveu no Everest.
                            </p>
                        </td>
                    </tr>
                </table>
                
                <!-- System Footer -->
                <div style="max-width: 600px; margin: 0 auto; text-align: center; padding-top: 24px;">
                    <p style="font-size: 12px; color: #55635c; margin: 0;">© {{ date('Y') }} Everest. Todos os direitos reservados.</p>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
