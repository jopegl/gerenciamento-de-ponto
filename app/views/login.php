<h2>Entrar no sistema</h2>
<p style="font-size: 14px; color: #52606d; margin-top: 0;">
    Informe seu CPF e e-mail cadastrados (RF02). Funcionários inativos não têm acesso.
</p>

<?php if ($erro): ?>
    <div class="alerta erro"><?= e($erro) ?></div>
<?php endif; ?>

<form method="post" action="?pagina=login" id="form-login">
    <label for="cpf">CPF</label>
    <input id="cpf" name="cpf" value="<?= e($cpf) ?>" placeholder="Somente 11 números" required>

    <label for="email">E-mail</label>
    <input id="email" name="email" type="email" value="<?= e($email) ?>" placeholder="seu.email@empresa.com.br" required>

    <button type="submit">Entrar</button>
</form>

<div class="ficha" style="margin-top: 24px;">
    <strong>Atalhos de teste (dados da carga inicial):</strong>
    <div class="acoes" style="margin-top: 8px;">
        <button type="button" class="btn-sec btn-pq" onclick="preencher('10000000001','ana.souza@empresa.com.br')">Admin (Ana Paula)</button>
        <button type="button" class="btn-sec btn-pq" onclick="preencher('10000000002','carlos.lima@empresa.com.br')">Gerente RH (Carlos)</button>
        <button type="button" class="btn-sec btn-pq" onclick="preencher('10000000003','mariana.costa@empresa.com.br')">Funcionário (Mariana)</button>
    </div>
</div>

<script>
function preencher(cpf, email) {
    document.getElementById('cpf').value = cpf;
    document.getElementById('email').value = email;
}
</script>
