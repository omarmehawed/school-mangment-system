import { Eraser } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';

type SignaturePadProps = {
    onChange: (dataUrl: string) => void;
    clearLabel?: string;
    placeholder?: string;
    height?: number;
};

/**
 * High-DPI HTML5 Canvas Signature Pad supporting finger touch, stylus, and mouse via Pointer Events.
 */
export function SignaturePad({
    onChange,
    clearLabel = 'Clear & Re-Sign',
    placeholder = 'Sign here with finger, stylus, or mouse',
    height = 170,
}: SignaturePadProps) {
    const canvasRef = useRef<HTMLCanvasElement | null>(null);
    const drawingRef = useRef(false);
    const [hasInk, setHasInk] = useState(false);

    useEffect(() => {
        const canvas = canvasRef.current;
        if (!canvas) return;
        const dpr = Math.max(window.devicePixelRatio || 1, 1);
        const rect = canvas.getBoundingClientRect();
        const width = Math.max(rect.width || 460, 260);
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
        const ctx = canvas.getContext('2d');
        if (ctx) {
            ctx.scale(dpr, dpr);
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.lineWidth = 2.4;
            ctx.strokeStyle = '#0f172a';
        }
    }, [height]);

    const pointFromEvent = (e: React.PointerEvent<HTMLCanvasElement>) => {
        const canvas = canvasRef.current!;
        const rect = canvas.getBoundingClientRect();
        return {
            x: e.clientX - rect.left,
            y: e.clientY - rect.top,
        };
    };

    const handlePointerDown = (e: React.PointerEvent<HTMLCanvasElement>) => {
        const canvas = canvasRef.current;
        const ctx = canvas?.getContext('2d');
        if (!canvas || !ctx) return;
        canvas.setPointerCapture(e.pointerId);
        drawingRef.current = true;
        const pt = pointFromEvent(e);
        ctx.beginPath();
        ctx.moveTo(pt.x, pt.y);
    };

    const handlePointerMove = (e: React.PointerEvent<HTMLCanvasElement>) => {
        if (!drawingRef.current) return;
        const ctx = canvasRef.current?.getContext('2d');
        if (!ctx) return;
        const pt = pointFromEvent(e);
        ctx.lineTo(pt.x, pt.y);
        ctx.stroke();
        if (!hasInk) setHasInk(true);
    };

    const handlePointerUp = () => {
        if (!drawingRef.current) return;
        drawingRef.current = false;
        const canvas = canvasRef.current;
        if (canvas && hasInk) {
            onChange(canvas.toDataURL('image/png'));
        } else if (canvas) {
            // Even a single stroke/dot marks ink
            setHasInk(true);
            onChange(canvas.toDataURL('image/png'));
        }
    };

    const handleClear = () => {
        const canvas = canvasRef.current;
        const ctx = canvas?.getContext('2d');
        if (!canvas || !ctx) return;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        setHasInk(false);
        onChange('');
    };

    return (
        <div className="space-y-2">
            <div className="relative overflow-hidden rounded-xl border-2 border-dashed border-slate-300 bg-white">
                <canvas
                    ref={canvasRef}
                    style={{ height: `${height}px`, touchAction: 'none' }}
                    className="w-full cursor-crosshair select-none"
                    onPointerDown={handlePointerDown}
                    onPointerMove={handlePointerMove}
                    onPointerUp={handlePointerUp}
                    onPointerCancel={handlePointerUp}
                />
                {!hasInk && (
                    <div className="pointer-events-none absolute inset-0 flex items-center justify-center text-xs text-slate-400">
                        {placeholder}
                    </div>
                )}
            </div>
            <div className="flex justify-end">
                <Button type="button" size="sm" variant="outline" onClick={handleClear}>
                    <Eraser className="me-1.5 size-3.5" />
                    {clearLabel}
                </Button>
            </div>
        </div>
    );
}
