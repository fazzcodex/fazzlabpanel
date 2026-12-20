import * as React from 'react';
import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import requestPasswordResetEmail from '@/api/auth/requestPasswordResetEmail';
import { httpErrorToHuman } from '@/api/http';
import AuthLayout from '@/components/auth/AuthLayout';
import LoginFormContainer from '@/components/auth/LoginFormContainer';
import { useStoreState } from 'easy-peasy';
import Field from '@/components/elements/Field';
import { Formik, FormikHelpers } from 'formik';
import { object, string } from 'yup';
import Button from '@/components/elements/Button';
import Reaptcha from 'reaptcha';
import useFlash from '@/plugins/useFlash';

interface Values {
    email: string;
}

export default () => {
    const ref = useRef<Reaptcha>(null);
    const [token, setToken] = useState('');

    const { clearFlashes, addFlash } = useFlash();
    const { enabled: recaptchaEnabled, siteKey } = useStoreState((state) => state.settings.data!.recaptcha);

    useEffect(() => {
        clearFlashes();
    }, []);

    const handleSubmission = ({ email }: Values, { setSubmitting, resetForm }: FormikHelpers<Values>) => {
        clearFlashes();

        // If there is no token in the state yet, request the token and then abort this submit request
        // since it will be re-submitted when the recaptcha data is returned by the component.
        if (recaptchaEnabled && !token) {
            ref.current!.execute().catch((error) => {
                console.error(error);

                setSubmitting(false);
                addFlash({ type: 'error', title: 'Error', message: httpErrorToHuman(error) });
            });

            return;
        }

        requestPasswordResetEmail(email, token)
            .then((response) => {
                resetForm();
                addFlash({ type: 'success', title: 'Berhasil', message: response });
            })
            .catch((error) => {
                console.error(error);
                addFlash({ type: 'error', title: 'Error', message: httpErrorToHuman(error) });
            })
            .then(() => {
                setToken('');
                if (ref.current) ref.current.reset();

                setSubmitting(false);
            });
    };

    return (
        <AuthLayout>
            <Formik
                onSubmit={handleSubmission}
                initialValues={{ email: '' }}
                validationSchema={object().shape({
                    email: string()
                        .email('Alamat email yang valid wajib diisi.')
                        .required('Alamat email yang valid wajib diisi.'),
                })}
            >
                {({ isSubmitting, setSubmitting, submitForm }) => (
                    <LoginFormContainer
                        eyebrow={'Pemulihan akun'}
                        title={'Lupa kata sandi?'}
                        subtitle={'Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.'}
                        footer={
                            <span>
                                Ingat kata sandi Anda?{' '}
                                <Link
                                    to={'/auth/login'}
                                    className={'font-semibold text-orange-300 no-underline transition-colors hover:text-orange-200'}
                                >
                                    Kembali ke masuk
                                </Link>
                            </span>
                        }
                    >
                        <Field
                            label={'Alamat Email'}
                            description={'Gunakan email yang terdaftar di akun FazzLab Anda.'}
                            name={'email'}
                            type={'email'}
                            placeholder={'nama@contoh.com'}
                            autoComplete={'email'}
                            disabled={isSubmitting}
                        />
                        <div className={'mt-7'}>
                            <Button type={'submit'} size={'xlarge'} disabled={isSubmitting} isLoading={isSubmitting}>
                                Kirim Tautan Reset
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
