import React, { useEffect, useRef, useState } from 'react';
import { Link, RouteComponentProps } from 'react-router-dom';
import login from '@/api/auth/login';
import AuthLayout from '@/components/auth/AuthLayout';
import LoginFormContainer from '@/components/auth/LoginFormContainer';
import { useStoreState } from 'easy-peasy';
import { Formik, FormikHelpers } from 'formik';
import { object, string } from 'yup';
import Field from '@/components/elements/Field';
import Button from '@/components/elements/Button';
import Reaptcha from 'reaptcha';
import useFlash from '@/plugins/useFlash';

interface Values {
    username: string;
    password: string;
}

const LoginContainer = ({ history }: RouteComponentProps) => {
    const ref = useRef<Reaptcha>(null);
    const [token, setToken] = useState('');

    const { clearFlashes, clearAndAddHttpError } = useFlash();
    const { enabled: recaptchaEnabled, siteKey } = useStoreState((state) => state.settings.data!.recaptcha);

    useEffect(() => {
        clearFlashes();
    }, []);

    const onSubmit = (values: Values, { setSubmitting }: FormikHelpers<Values>) => {
        clearFlashes();

        // If there is no token in the state yet, request the token and then abort this submit request
        // since it will be re-submitted when the recaptcha data is returned by the component.
        if (recaptchaEnabled && !token) {
            ref.current!.execute().catch((error) => {
                console.error(error);

                setSubmitting(false);
                clearAndAddHttpError({ error });
            });

            return;
        }

        login({ ...values, recaptchaData: token })
            .then((response) => {
                if (response.complete) {
                    // @ts-expect-error this is valid
                    window.location = response.intended || '/';
                    return;
                }

                history.replace('/auth/login/checkpoint', { token: response.confirmationToken });
            })
            .catch((error) => {
                console.error(error);

                setToken('');
                if (ref.current) ref.current.reset();

                setSubmitting(false);
                clearAndAddHttpError({ error });
            });
    };

    return (
        <AuthLayout>
            <Formik
                onSubmit={onSubmit}
                initialValues={{ username: '', password: '' }}
                validationSchema={object().shape({
                    username: string().required('Username atau email wajib diisi.'),
                    password: string().required('Kata sandi wajib diisi.'),
                })}
            >
                {({ isSubmitting, setSubmitting, submitForm }) => (
                    <LoginFormContainer
                        eyebrow={'Selamat datang kembali'}
                        title={'Masuk ke FazzLab'}
                        subtitle={'Kelola server, domain, dan pesanan Anda dari satu panel.'}
                        footer={
                            <span>
                                Belum punya akun?{' '}
                                <a
                                    href={'/auth/register'}
                                    className={'font-semibold text-orange-300 no-underline transition-colors hover:text-orange-200'}
                                >
                                    Daftar gratis
                                </a>
                            </span>
                        }
                    >
                        <Field
                            type={'text'}
                            label={'Username atau Email'}
                            name={'username'}
                            placeholder={'nama@contoh.com'}
                            autoComplete={'username'}
                            disabled={isSubmitting}
                        />
                        <div className={'mt-5'}>
                            <div className={'mb-1 flex items-center justify-between'}>
                                <label className={'text-xs font-semibold uppercase text-neutral-200'} htmlFor={'password'}>
                                    Kata Sandi
                                </label>
                                <Link
                                    to={'/auth/password'}
                                    className={'text-xs font-semibold text-orange-300 no-underline transition-colors hover:text-orange-200'}
                                >
                                    Lupa kata sandi?
                                </Link>
                            </div>
                            <Field
                                id={'password'}
                                type={'password'}
                                name={'password'}
                                placeholder={'Masukkan kata sandi'}
                                autoComplete={'current-password'}
                                disabled={isSubmitting}
                            />
                        </div>
                        <div className={'mt-7'}>
                            <Button type={'submit'} size={'xlarge'} isLoading={isSubmitting} disabled={isSubmitting}>
                                Masuk ke Panel
                            </Button>
                        </div>
                        {recaptchaEnabled && (
                            <Reaptcha
                                ref={ref}
                                size={'invisible'}
                                sitekey={siteKey || '_invalid_key'}
                                onVerify={(response) => {
                                    setToken(response);
                                    submitForm();
                                }}
                                onExpire={() => {
                                    setSubmitting(false);
                                    setToken('');
                                }}
                            />
                        )}
                    </LoginFormContainer>
                )}
            </Formik>
        </AuthLayout>
    );
};

export default LoginContainer;
