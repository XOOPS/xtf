<?php

declare(strict_types=1);

namespace Xtf\Enum;

/**
 * Backed enum for Chart.js chart types supported by ChartWidget.
 */
enum ChartType: string
{
    case Bar = 'bar';
    case Line = 'line';
    case Doughnut = 'doughnut';
    case Pie = 'pie';
}
