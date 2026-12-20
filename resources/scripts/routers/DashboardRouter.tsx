import React from 'react';
import { matchPath, NavLink, Route, Switch } from 'react-router-dom';
import NavigationBar from '@/components/NavigationBar';
import Breadcrumbs from '@/components/elements/Breadcrumbs';
import DashboardContainer from '@/components/dashboard/DashboardContainer';
import { NotFound } from '@/components/elements/ScreenBlock';
import TransitionRouter from '@/TransitionRouter';
import SubNavigation from '@/components/elements/SubNavigation';
import { useLocation } from 'react-router';
import Spinner from '@/components/elements/Spinner';
import routes from '@/routers/routes';

export default () => {
    const location = useLocation();

    const activeRouteName = routes.account
        .filter((route) => !!route.name)
        .map((route) => ({
            name: route.name as string,
            path: `/account/${route.path}`.replace('//', '/'),
            exact: route.exact,
        }))
        .filter(({ path, exact }) => !!matchPath(location.pathname, { path, exact }))
        .sort((a, b) => b.path.length - a.path.length)[0]?.name;

    return (
        <>
            <NavigationBar />
            {location.pathname.startsWith('/account') && (
                <SubNavigation>
                    <div>
                        {routes.account
                            .filter((route) => !!route.name)
                            .map(({ path, name, exact = false }) => (
                                <NavLink key={path} to={`/account/${path}`.replace('//', '/')} exact={exact}>
                                    {name}
                                </NavLink>
                            ))}
                    </div>
                </SubNavigation>
            )}
            {location.pathname.startsWith('/account') && (
                <div className={'mx-4 mt-3 max-w-[1200px] xl:mx-auto'}>
                    <Breadcrumbs items={activeRouteName ? [{ label: activeRouteName }] : []} />
                </div>
            )}
            <TransitionRouter>
                <React.Suspense fallback={<Spinner centered />}>
                    <Switch location={location}>
                        <Route path={'/'} exact>
                            <DashboardContainer />
                        </Route>
                        {routes.account.map(({ path, component: Component }) => (
                            <Route key={path} path={`/account/${path}`.replace('//', '/')} exact>
                                <Component />
                            </Route>
                        ))}
                        <Route path={'*'}>
                            <NotFound />
                        </Route>
                    </Switch>
                </React.Suspense>
            </TransitionRouter>
        </>
    );
};
