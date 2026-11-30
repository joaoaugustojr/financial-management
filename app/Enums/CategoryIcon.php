<?php

namespace App\Enums;

/**
 * Curated Lucide icons a category can use (names match @lucide/vue exports in kebab-case).
 */
enum CategoryIcon: string
{
    case House = 'house';
    case Car = 'car';
    case Gamepad = 'gamepad-2';
    case Briefcase = 'briefcase';
    case Heart = 'heart';
    case Cart = 'shopping-cart';
    case Utensils = 'utensils';
    case Pill = 'pill';
    case Book = 'book-open';
    case Plane = 'plane';
    case Paw = 'paw-print';
    case Gift = 'gift';
    /** Default for a category created on the fly while categorizing. */
    case Tag = 'tag';
}
