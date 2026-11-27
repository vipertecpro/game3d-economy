<?php

namespace Vipertecpro\Game3dEconomy;

enum PurchaseStatus: string
{
    /** Waiting on the player (a store sheet is open) or on the store. */
    case Pending = 'pending';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Failed = 'failed';
}
