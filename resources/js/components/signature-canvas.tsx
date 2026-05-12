import { Eraser } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';

type Props = {
    /** Called with a PNG data URL whenever the user finishes a stroke. */
    onChange: (dataUrl: string | null) => void;
    width?: number;
    height?: number;
    className?: string;
};

/**
 * Minimal HTML5 signature pad. Stores the rendered PNG as a base64 data URL
 * via the `onChange` callback. Calling `onChange(null)` signals an empty pad.
 */
export function SignatureCanvas({
    onChange,
    width = 520,
    height = 160,
    className,
}: Props) {
    const canvasRef = useRef<HTMLCanvasElement>(null);
    const [drawing, setDrawing] = useState(false);
    const [touched, setTouched] = useState(false);

    useEffect(() => {
        const canvas = canvasRef.current;
        if (!canvas) {
            return;
        }
        const ctx = canvas.getContext('2d');
        if (!ctx) {
            return;
        }
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.strokeStyle = '#111';
    }, []);

    const point = (
        e: React.PointerEvent<HTMLCanvasElement>,
    ): { x: number; y: number } => {
        const rect = e.currentTarget.getBoundingClientRect();
        return {
            x: ((e.clientX - rect.left) / rect.width) * e.currentTarget.width,
            y: ((e.clientY - rect.top) / rect.height) * e.currentTarget.height,
        };
    };

    const start = (e: React.PointerEvent<HTMLCanvasElement>) => {
        e.preventDefault();
        e.currentTarget.setPointerCapture(e.pointerId);
        const ctx = e.currentTarget.getContext('2d');
        if (!ctx) {
            return;
        }
        const p = point(e);
        ctx.beginPath();
        ctx.moveTo(p.x, p.y);
        setDrawing(true);
    };

    const move = (e: React.PointerEvent<HTMLCanvasElement>) => {
        if (!drawing) {
            return;
        }
        const ctx = e.currentTarget.getContext('2d');
        if (!ctx) {
            return;
        }
        const p = point(e);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
    };

    const end = (e: React.PointerEvent<HTMLCanvasElement>) => {
        if (!drawing) {
            return;
        }
        setDrawing(false);
        setTouched(true);
        onChange(e.currentTarget.toDataURL('image/png'));
    };

    const clear = () => {
        const canvas = canvasRef.current;
        if (!canvas) {
            return;
        }
        const ctx = canvas.getContext('2d');
        ctx?.clearRect(0, 0, canvas.width, canvas.height);
        setTouched(false);
        onChange(null);
    };

    return (
        <div className={className}>
            <canvas
                ref={canvasRef}
                width={width}
                height={height}
                onPointerDown={start}
                onPointerMove={move}
                onPointerUp={end}
                onPointerLeave={end}
                className="bg-background border-sidebar-border/70 dark:border-sidebar-border w-full rounded-md border touch-none cursor-crosshair"
                style={{ aspectRatio: `${width} / ${height}` }}
            />
            <div className="text-muted-foreground mt-2 flex items-center justify-between text-xs">
                <span>
                    {touched ? 'Signed' : 'Draw your signature above'}
                </span>
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    onClick={clear}
                    disabled={!touched}
                >
                    <Eraser className="size-3.5" /> Clear
                </Button>
            </div>
        </div>
    );
}
