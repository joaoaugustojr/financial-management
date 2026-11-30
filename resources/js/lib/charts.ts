import { h, render } from 'vue';
import ChartTooltip from '@/components/ChartTooltip.vue';
import { formatShortMonthName } from '@/lib/dates';

export type TooltipLine = {
    label: string;
    cents: number;
    color?: string;
    dashed?: boolean;
    signed?: boolean;
};

export type TooltipContent = {
    title: string;
    lines: TooltipLine[];
    total: TooltipLine & { tone?: 'positive' | 'negative' };
};

export type MonthPoint<T> = T & { index: number };

/** Months on a numeric x axis: unovis places each one at its index. */
export function monthPoints<T extends { month: string }>(
    months: T[],
): MonthPoint<T>[] {
    return months.map((month, index) => ({ ...month, index }));
}

/** x axis props: one tick per month, labelled "Jan". */
export function monthAxis(points: MonthPoint<{ month: string }>[]) {
    return {
        type: 'x' as const,
        tickLine: false,
        domainLine: false,
        gridLine: false,
        tickValues: points.map((point) => point.index),
        tickFormat: (tick: number | Date) => {
            const point = points[Number(tick)];

            return point ? formatShortMonthName(point.month) : '';
        },
    };
}

const compactMoney = new Intl.NumberFormat('pt-BR', {
    notation: 'compact',
    maximumFractionDigits: 1,
});

/** y axis props for cents, labelled "15 mil". */
export const moneyAxis = {
    type: 'y',
    numTicks: 4,
    tickLine: false,
    domainLine: false,
    tickFormat: (tick: number | Date) =>
        Number(tick) === 0 ? '0' : compactMoney.format(Number(tick) / 100),
} as const;

/**
 * A unovis crosshair template: renders ChartTooltip to HTML on the client only, so the
 * server and the browser render the same markup (the kit's componentToString does not).
 */
export function tooltipTemplate<T>(content: (datum: T) => TooltipContent) {
    return (datum: T): string => {
        const element = document.createElement('div');
        render(h(ChartTooltip<T>, { payload: datum, content }), element);

        return element.innerHTML;
    };
}
