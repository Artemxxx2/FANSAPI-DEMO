import InputError from '@/components/form/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface TextFieldProps {
    id: string;
    label: string;
    type?: string;
    value: string;
    error?: string;
    placeholder?: string;
    autoComplete?: string;
    required?: boolean;
    onChange: (value: string) => void;
}

export function TextField({
    id,
    label,
    type = 'text',
    value,
    error,
    placeholder,
    autoComplete,
    required = false,
    onChange,
}: TextFieldProps) {
    return (
        <div className="space-y-2">
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                type={type}
                autoComplete={autoComplete}
                value={value}
                onChange={(e) => onChange(e.target.value)}
                placeholder={placeholder}
                required={required}
                aria-invalid={Boolean(error)}
            />
            <InputError message={error} />
        </div>
    );
}
