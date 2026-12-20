import React, { useState } from 'react';
import { Link, RouteComponentProps } from 'react-router-dom';
import loginCheckpoint from '@/api/auth/loginCheckpoint';
import AuthLayout from '@/components/auth/AuthLayout';
import LoginFormContainer from '@/components/auth/LoginFormContainer';
import { ActionCreator } from 'easy-peasy';
import { StaticContext } from 'react-router';
import { useFormikContext, withFormik } from 'formik';
import useFlash from '@/plugins/useFlash';
import { FlashStore } from '@/state/flashes';
import Field from '@/components/elements/Field';
import Button from '@/components/elements/Button';

interface Values {
    code: string;
    recoveryCode: string;
}

type OwnProps = RouteComponentProps<Record<string, string | undefined>, StaticContext, { token?: string }>;

type Props = OwnProps & {
    clearAndAddHttpError: ActionCreator<FlashStore['clearAndAddHttpError']['payload']>;
};

const LoginCheckpointContainer = () => {
    const { isSubmitting, setFieldValue } = useFormikContext<Values>();
    const [isMissingDevice, setIsMissingDevice] = useState(false);

    return (
        <AuthLayout>
            <LoginFormContainer
                eyebrow={'Keamanan akun'}
                title={'Verifikasi dua langkah'}
                subtitle={
                    isMissingDevice
                        ? 'Masukkan salah satu kode pemulihan yang Anda simpan saat mengaktifkan verifikasi dua langkah.'
                        : 'Masukkan kode 6 digit dari aplikasi authenticator Anda untuk melanjutkan.'
                }
                footer={
                    <span>
                        Kode tidak tersedia?{' '}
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
                    label={isMissingDevice ? 'Kode Pemulihan' : 'Kode Autentikasi'}
                    name={isMissingDevice ? 'recoveryCode' : 'code'}
                    description={
                        isMissingDevice
                            ? 'Kode pemulihan hanya dapat dipakai sekali.'
                            : 'Kode berubah setiap 30 detik.'
                    }
                    type={'text'}
                    placeholder={isMissingDevice ? 'Masukkan kode pemulihan' : '000000'}
                    autoComplete={'one-time-code'}
                    autoFocus
                    disabled={isSubmitting}
                />
                <div className={'mt-7'}>
                    <Button size={'xlarge'} type={'submit'} disabled={isSubmitting} isLoading={isSubmitting}>
                        Lanjutkan
                    </Button>
                </div>
                <div className={'mt-6 text-center'}>
                    <button
                        type={'button'}
                        onClick={() => {
                            setFieldValue('code', '');
                            setFieldValue('recoveryCode', '');
                            setIsMissingDevice((s) => !s);
                        }}
                        className={
                            'text-xs font-semibold uppercase text-neutral-400 underline-offset-4 transition-colors hover:text-orange-300 hover:underline'
                        }
                    >
                        {!isMissingDevice ? 'Saya kehilangan perangkat' : 'Saya punya perangkat'}
                    </button>
                </div>
            </LoginFormContainer>
        </AuthLayout>
    );
};

const EnhancedForm = withFormik<Props, Values>({
    handleSubmit: ({ code, recoveryCode }, { setSubmitting, props: { clearAndAddHttpError, location } }) => {
        loginCheckpoint(location.state?.token || '', code, recoveryCode)
            .then((response) => {
                if (response.complete) {
                    // @ts-expect-error this is valid
                    window.location = response.intended || '/';
                    return;
                }

                setSubmitting(false);
            })
            .catch((error) => {
                console.error(error);
                setSubmitting(false);
                clearAndAddHttpError({ error });
            });
    },

    mapPropsToValues: () => ({
        code: '',
        recoveryCode: '',
    }),
})(LoginCheckpointContainer);

export default ({ history, location, ...props }: OwnProps) => {
    const { clearAndAddHttpError } = useFlash();

    if (!location.state?.token) {
        history.replace('/auth/login');

        return null;
    }

    return (
        <EnhancedForm clearAndAddHttpError={clearAndAddHttpError} history={history} location={location} {...props} />
    );
};
