import React from 'react';
import { RouteComponentProps } from 'react-router';
import { Link } from 'react-router-dom';
import performPasswordReset from '@/api/auth/performPasswordReset';
import { httpErrorToHuman } from '@/api/http';
import AuthLayout from '@/components/auth/AuthLayout';
import LoginFormContainer from '@/components/auth/LoginFormContainer';
import { Actions, useStoreActions } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import { Formik, FormikHelpers } from 'formik';
import { object, ref, string } from 'yup';
import Field from '@/components/elements/Field';
import Input from '@/components/elements/Input';
import Button from '@/components/elements/Button';

interface Values {
    password: string;
    passwordConfirmation: string;
}

export default ({ match, location }: RouteComponentProps<{ token: string }>) => {
    const parsed = new URLSearchParams(location.search);
    const email = parsed.get('email') || '';

    const { clearFlashes, addFlash } = useStoreActions((actions: Actions<ApplicationStore>) => actions.flashes);

    const submit = ({ password, passwordConfirmation }: Values, { setSubmitting }: FormikHelpers<Values>) => {
        clearFlashes();
        performPasswordReset(email, { token: match.params.token, password, passwordConfirmation })
            .then(() => {
                // @ts-expect-error this is valid
                window.location = '/';
            })
            .catch((error) => {
                console.error(error);

                setSubmitting(false);
                addFlash({ type: 'error', title: 'Error', message: httpErrorToHuman(error) });
            });
    };

    return (
        <AuthLayout>
            <Formik
                onSubmit={submit}
                initialValues={{
                    password: '',
                    passwordConfirmation: '',
                }}
                validationSchema={object().shape({
                    password: string()
                        .required('Kata sandi baru wajib diisi.')
                        .min(8, 'Kata sandi baru minimal 8 karakter.'),
                    passwordConfirmation: string()
                        .required('Konfirmasi kata sandi wajib diisi.')
                        // @ts-expect-error this is valid
                        .oneOf([ref('password'), null], 'Konfirmasi kata sandi tidak cocok.'),
                })}
            >
                {({ isSubmitting }) => (
                    <LoginFormContainer
                        eyebrow={'Pemulihan akun'}
                        title={'Buat kata sandi baru'}
                        subtitle={'Pilih kata sandi yang kuat dan belum pernah Anda pakai sebelumnya.'}
                        footer={
                            <span>
                                Butuh bantuan?{' '}
                                <Link
                                    to={'/auth/login'}
                                    className={'font-semibold text-orange-300 no-underline transition-colors hover:text-orange-200'}
                                >
                                    Kembali ke masuk
                                </Link>
                            </span>
                        }
                    >
                        {email && (
                            <div className={'mb-5'}>
                                <label className={'mb-1 block text-xs font-semibold uppercase text-neutral-200'}>Email</label>
                                <Input value={email} disabled />
                            </div>
                        )}
                        <Field
                            label={'Kata Sandi Baru'}
                            name={'password'}
                            type={'password'}
                            placeholder={'Minimal 8 karakter'}
                            autoComplete={'new-password'}
                            description={'Gunakan minimal 8 karakter untuk keamanan akun Anda.'}
                            disabled={isSubmitting}
                        />
                        <div className={'mt-5'}>
                            <Field
                                label={'Ulangi Kata Sandi'}
                                name={'passwordConfirmation'}
                                type={'password'}
                                placeholder={'Ulangi kata sandi baru'}
                                autoComplete={'new-password'}
                                disabled={isSubmitting}
                            />
                        </div>
                        <div className={'mt-7'}>
                            <Button size={'xlarge'} type={'submit'} disabled={isSubmitting} isLoading={isSubmitting}>
                                Simpan Kata Sandi
                            </Button>
                        </div>
                    </LoginFormContainer>
                )}
            </Formik>
        </AuthLayout>
    );
};
