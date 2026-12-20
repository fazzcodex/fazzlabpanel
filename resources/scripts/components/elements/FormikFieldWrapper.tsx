import React from 'react';
import { Field, FieldProps } from 'formik';
import InputError from '@/components/elements/InputError';
import Label from '@/components/elements/Label';

interface Props {
    id?: string;
    name: string;
    children: React.ReactNode;
    className?: string;
    label?: string;
    description?: string;
    validate?: (value: any) => undefined | string | Promise<any>;
}

const FormikFieldWrapper = ({ id, name, label, className, description, validate, children }: Props) => (
    <Field name={name} validate={validate}>
        {({ field, form: { errors, touched } }: FieldProps) => {
            const hasError = Boolean(touched[field.name] && errors[field.name]);

            return (
                <div
                    className={['fazz-field', className, hasError ? 'has-error' : undefined].filter(Boolean).join(' ')}
                >
                    {label && (
                        <Label className={'fazz-label'} htmlFor={id}>
                            {label}
                        </Label>
                    )}
                    {children}
                    {(hasError || description) && (
                        <div className={hasError ? 'fazz-error' : 'fazz-help'}>
                            <InputError errors={errors} touched={touched} name={field.name}>
                                {description || null}
                            </InputError>
                        </div>
                    )}
                </div>
            );
        }}
    </Field>
);

export default FormikFieldWrapper;
