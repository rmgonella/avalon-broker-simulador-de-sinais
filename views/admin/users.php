<?php ob_start(); ?>

<?php if ($success): ?>
<div class="bg-green-500 bg-opacity-10 border border-green-500 border-opacity-30 rounded-xl p-4 mb-6 text-green-400 text-sm">
    ✅ <?= htmlspecialchars($success) ?>
</div>
<?php endif; ?>

<div class="card rounded-xl overflow-hidden">
    <div class="p-4 border-b border-gray-800 flex items-center justify-between">
        <h3 class="text-white font-semibold">Usuários Cadastrados</h3>
        <span class="text-gray-500 text-sm"><?= count($users) ?> usuários</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="border-b border-gray-800">
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">ID</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Nome</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">E-mail</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Tipo</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Status</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Cadastro</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-800">
                <?php foreach ($users as $u): ?>
                <tr class="hover:bg-gray-900 transition-colors">
                    <td class="px-4 py-3 text-gray-500 text-xs">#<?= $u['id'] ?></td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-full bg-green-500 flex items-center justify-center text-white text-xs font-bold">
                                <?= strtoupper(substr($u['nome'], 0, 1)) ?>
                            </div>
                            <span class="text-white text-sm"><?= htmlspecialchars($u['nome']) ?></span>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-gray-400 text-sm"><?= htmlspecialchars($u['email']) ?></td>
                    <td class="px-4 py-3">
                        <span class="inline-flex px-2 py-0.5 rounded text-xs <?= $u['tipo'] === 'admin' ? 'bg-purple-500 bg-opacity-20 text-purple-400' : 'bg-blue-500 bg-opacity-20 text-blue-400' ?>">
                            <?= ucfirst($u['tipo']) ?>
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="inline-flex px-2 py-0.5 rounded text-xs <?= $u['ativo'] ? 'badge-win' : 'badge-loss' ?>">
                            <?= $u['ativo'] ? 'Ativo' : 'Inativo' ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-500 text-xs"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                    <td class="px-4 py-3">
                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <form method="POST" action="/admin/users/delete" onsubmit="return confirm('Excluir usuário <?= htmlspecialchars($u['nome']) ?>?')">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button type="submit" class="text-red-500 hover:text-red-400 text-xs transition-colors">Excluir</button>
                        </form>
                        <?php else: ?>
                        <span class="text-gray-600 text-xs">Você</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
include VIEWS_PATH . '/layouts/main.php';
?>
