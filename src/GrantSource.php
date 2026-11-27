<?php

namespace Vipertecpro\Game3dEconomy;

/** How an entitlement was given: earned in play, or bought. A refund takes back only what was bought. */
enum GrantSource: string
{
    case Earned = 'earned';
    case Bought = 'bought';
}
