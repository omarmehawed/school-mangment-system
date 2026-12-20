import {
    Area,
    AreaChart,
    Bar,
    BarChart,
    CartesianGrid,
    Cell,
    Line,
    LineChart,
    Pie,
    PieChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';

export type ChartVariant = 'line' | 'bar' | 'area' | 'pie' | 'donut';

export type ChartDatum = {
    name: string;
    value: number;
};

const CHART_COLORS = [
    'var(--color-chart-1)',
    'var(--color-chart-2)',
    'var(--color-chart-3)',
    'var(--color-chart-4)',
    'var(--color-chart-5)',
];

type ChartCardProps = {
    title: string;
    description?: string;
    variant: ChartVariant;
    data: ChartDatum[];
    height?: number;
};

export function ChartCard({ title, description, variant, data, height = 240 }: ChartCardProps) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">{title}</CardTitle>
                {description && <CardDescription>{description}</CardDescription>}
            </CardHeader>
            <CardContent>
                <div style={{ width: '100%', height }} dir="ltr">
                    <ResponsiveContainer width="100%" height="100%">
                        {variant === 'line' ? (
                            <LineChart data={data}>
                                <CartesianGrid strokeDasharray="3 3" className="stroke-border" />
                                <XAxis dataKey="name" className="text-xs" />
                                <YAxis className="text-xs" />
                                <Tooltip />
                                <Line type="monotone" dataKey="value" stroke="var(--color-chart-1)" strokeWidth={2} />
                            </LineChart>
                        ) : variant === 'bar' ? (
                            <BarChart data={data}>
                                <CartesianGrid strokeDasharray="3 3" className="stroke-border" />
                                <XAxis dataKey="name" className="text-xs" />
                                <YAxis className="text-xs" />
                                <Tooltip />
                                <Bar dataKey="value" fill="var(--color-chart-2)" radius={[4, 4, 0, 0]} />
                            </BarChart>
                        ) : variant === 'area' ? (
                            <AreaChart data={data}>
                                <CartesianGrid strokeDasharray="3 3" className="stroke-border" />
                                <XAxis dataKey="name" className="text-xs" />
                                <YAxis className="text-xs" />
                                <Tooltip />
                                <Area type="monotone" dataKey="value" stroke="var(--color-chart-3)" fill="var(--color-chart-3)" fillOpacity={0.2} />
                            </AreaChart>
                        ) : (
                            <PieChart>
                                <Tooltip />
                                <Pie
                                    data={data}
                                    dataKey="value"
                                    nameKey="name"
                                    innerRadius={variant === 'donut' ? 50 : 0}
                                    outerRadius={80}
                                    paddingAngle={2}
                                >
                                    {data.map((_, index) => (
                                        <Cell key={index} fill={CHART_COLORS[index % CHART_COLORS.length]} />
                                    ))}
                                </Pie>
                            </PieChart>
                        )}
                    </ResponsiveContainer>
                </div>
            </CardContent>
        </Card>
    );
}
