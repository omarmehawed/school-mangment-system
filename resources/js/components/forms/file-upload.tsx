import { FileText, Upload, X } from 'lucide-react';
import { useRef, useState } from 'react';
import type { ChangeEvent, DragEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

type FileUploadProps = {
    accept?: string;
    multiple?: boolean;
    maxSizeMb?: number;
    error?: string;
    onChange: (files: File[]) => void;
    label?: string;
};

export function FileUpload({
    accept,
    multiple = false,
    maxSizeMb = 10,
    error,
    onChange,
    label = 'Drag and drop files here, or click to select',
}: FileUploadProps) {
    const inputRef = useRef<HTMLInputElement | null>(null);
    const [files, setFiles] = useState<File[]>([]);
    const [localError, setLocalError] = useState<string | undefined>();
    const [dragging, setDragging] = useState(false);

    const handleFiles = (incoming: FileList | null) => {
        if (!incoming) return;
        const maxBytes = maxSizeMb * 1024 * 1024;
        const list = Array.from(incoming);
        const oversized = list.find((f) => f.size > maxBytes);
        if (oversized) {
            setLocalError(`File "${oversized.name}" exceeds the ${maxSizeMb} MB limit.`);
            return;
        }
        setLocalError(undefined);
        const next = multiple ? [...files, ...list] : list.slice(0, 1);
        setFiles(next);
        onChange(next);
    };

    const removeAt = (index: number) => {
        const next = files.filter((_, i) => i !== index);
        setFiles(next);
        onChange(next);
    };

    const onDrop = (e: DragEvent<HTMLDivElement>) => {
        e.preventDefault();
        setDragging(false);
        handleFiles(e.dataTransfer.files);
    };

    return (
        <div className="space-y-2">
            <div
                onDragOver={(e) => {
                    e.preventDefault();
                    setDragging(true);
                }}
                onDragLeave={() => setDragging(false)}
                onDrop={onDrop}
                onClick={() => inputRef.current?.click()}
                className={cn(
                    'flex cursor-pointer flex-col items-center justify-center rounded-lg border border-dashed p-6 text-center transition-colors hover:bg-muted/40',
                    dragging && 'border-primary bg-muted/50',
                )}
            >
                <Upload className="mb-2 size-6 text-muted-foreground" />
                <p className="text-sm font-medium">{label}</p>
                <p className="mt-1 text-xs text-muted-foreground">Max {maxSizeMb} MB</p>
                <input
                    ref={inputRef}
                    type="file"
                    accept={accept}
                    multiple={multiple}
                    className="hidden"
                    onChange={(e: ChangeEvent<HTMLInputElement>) => handleFiles(e.target.files)}
                />
            </div>

            {files.length > 0 && (
                <ul className="space-y-1.5">
                    {files.map((file, idx) => (
                        <li key={`${file.name}-${idx}`} className="flex items-center justify-between rounded-md border px-3 py-2 text-xs">
                            <span className="flex items-center gap-2 truncate">
                                <FileText className="size-4 shrink-0 text-muted-foreground" />
                                <span className="truncate font-medium">{file.name}</span>
                                <span className="text-muted-foreground">({(file.size / 1024).toFixed(1)} KB)</span>
                            </span>
                            <Button type="button" variant="ghost" size="icon" className="size-6" onClick={() => removeAt(idx)}>
                                <X className="size-3.5" />
                            </Button>
                        </li>
                    ))}
                </ul>
            )}

            <InputError message={error ?? localError} />
        </div>
    );
}
