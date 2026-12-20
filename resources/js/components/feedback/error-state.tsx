import { AlertTriangle } from 'lucide-react';
import type { ReactNode } from 'react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';

type ErrorStateProps = {
    title: string;
    description: string;
    action?: ReactNode;
};

export function ErrorState({ title, description, action }: ErrorStateProps) {
    return (
        <Alert variant="destructive" className="my-4">
            <AlertTriangle className="size-4" />
            <AlertTitle>{title}</AlertTitle>
            <AlertDescription className="mt-1 flex flex-col gap-3">
                <span>{description}</span>
                {action && <div>{action}</div>}
            </AlertDescription>
        </Alert>
    );
}
