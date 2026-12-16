<?php

namespace App\Console\Commands;

use App\Monitoring\ProcessCheckResult;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('checks:decide')]
#[Description('Süresi dolmuş çok bölgeli kontrol kovalarını çoğunluk oyuyla sonuçlandırır')]
class DecideCheckQuorums extends Command
{
    public function handle(ProcessCheckResult $processor): int
    {
        $decided = $processor->decidePendingBuckets();

        $this->info("{$decided} kontrol kovası sonuçlandırıldı.");

        return self::SUCCESS;
    }
}
