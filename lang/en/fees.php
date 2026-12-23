<?php

declare(strict_types=1);

return [
    'entrance' => 'Entrance fee',
    'additional' => 'Additional payment of the member fees before the membership',
    'regular' => 'Member fee',
    'would_change' => "Saving recalculates the fees already deducted and changes the balance of the member's account.",
    'balance' => 'Account balance',
    'removed' => [
        1 => 'Cancelled deductions of member fees',
        2 => 'Cancelled deductions of the entrance fee',
    ],
    'added' => [
        1 => 'New deductions of member fees',
        2 => 'New deductions of the entrance fee',
    ],
    'no_account' => [
        221101 => 'Member fees cannot be recalculated: the operator has no operating account.',
        221102 => 'The entrance fee cannot be recalculated: the operator has no infrastructure account.',
    ],
];
