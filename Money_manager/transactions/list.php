<?php foreach ($transactions as $transaction): ?>
    <div class="transaction-item">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="p-2 rounded-full <?php echo $transaction['type'] === 'income' ? 'bg-green-100 dark:bg-green-900/30' : 'bg-red-100 dark:bg-red-900/30'; ?>">
                    <i class="fas <?php echo $transaction['type'] === 'income' ? 'fa-arrow-up text-green-500' : 'fa-arrow-down text-red-500'; ?>"></i>
                </div>
                <div>
                    <h4 class="font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($transaction['description']); ?></h4>
                    <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($transaction['category']); ?></p>
                </div>
            </div>
            <div class="text-right">
                <p class="font-medium <?php echo $transaction['type'] === 'income' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'; ?>">
                    <?php echo $transaction['type'] === 'income' ? '+' : '-'; ?><?php echo formatCurrency($transaction['amount']); ?>
                </p>
                <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo date('M j, Y', strtotime($transaction['date'])); ?></p>
            </div>
        </div>
    </div>
<?php endforeach; ?> 