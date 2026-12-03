import { Link, usePage } from '@inertiajs/react';
import { ChevronsUpDown, LogOut, Settings, Wheat } from 'lucide-react';

import AppLogo from '@/components/app-logo';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useInitials } from '@/hooks/use-initials';
import { useMobileNavigation } from '@/hooks/use-mobile-navigation';
import { isActive, visibleNavGroups } from '@/lib/navigation';
import { logout } from '@/routes';
import settings from '@/routes/settings';

const roleLabel: Record<string, string> = {
    'system-admin': 'System Administrator',
    'farm-admin': 'Farm Administrator',
};

export function AppSidebar() {
    const { auth, farm } = usePage().props;
    const { url } = usePage();
    const { isMobile, setOpenMobile } = useSidebar();
    const closeOnMobile = () => isMobile && setOpenMobile(false);

    return (
        <Sidebar collapsible="icon">
            <SidebarHeader className="px-3 pt-5 pb-3">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="hover:bg-transparent"
                        >
                            <Link href={auth.home} prefetch onClick={closeOnMobile}>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="scroll-fade gap-1 px-1 py-2">
                {visibleNavGroups(auth.can).map((group) => (
                    <SidebarGroup key={group.title} className="py-1">
                        <SidebarGroupLabel className="text-[9px] font-bold tracking-[0.18em] text-sidebar-foreground/55 uppercase">
                            {group.title}
                        </SidebarGroupLabel>
                        <SidebarMenu className="gap-1">
                            {group.items.map((item) => (
                                <SidebarMenuItem key={item.href}>
                                    <SidebarMenuButton
                                        asChild
                                        isActive={isActive(url, item.href)}
                                        tooltip={item.title}
                                        className="h-11 rounded-[12px] text-[13px] font-medium transition-transform hover:translate-x-0.5 motion-reduce:hover:translate-x-0 [&>svg]:text-[#b9dcaa]"
                                    >
                                        <Link href={item.href} prefetch onClick={closeOnMobile}>
                                            <item.icon />
                                            <span>{item.title}</span>
                                        </Link>
                                    </SidebarMenuButton>
                                </SidebarMenuItem>
                            ))}
                        </SidebarMenu>
                    </SidebarGroup>
                ))}
            </SidebarContent>

            <SidebarFooter className="gap-3 p-3">
                {farm && (
                    <div className="flex items-center gap-3 rounded-[14px] border border-white/10 bg-white/[0.06] p-3 group-data-[collapsible=icon]:hidden">
                        <div className="flex size-9 shrink-0 items-center justify-center rounded-[11px] bg-white/10 text-leaf">
                            <Wheat className="size-4" />
                        </div>
                        <div className="min-w-0 leading-tight">
                            <p className="truncate text-[12px] font-semibold text-white">
                                {farm.name}
                            </p>
                            {farm.address && (
                                <p className="truncate text-[10px] text-sidebar-foreground/65">
                                    {farm.address}
                                </p>
                            )}
                        </div>
                    </div>
                )}
                <NavUser
                    roleName={roleLabel[auth.roles[0]] ?? 'User'}
                    onNavigate={closeOnMobile}
                />
            </SidebarFooter>
        </Sidebar>
    );
}

function NavUser({
    roleName,
    onNavigate,
}: {
    roleName: string;
    onNavigate: () => void;
}) {
    const { auth } = usePage().props;
    const getInitials = useInitials();
    const cleanup = useMobileNavigation();
    const { isMobile, state } = useSidebar();

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <SidebarMenuButton
                            size="lg"
                            className="rounded-[12px] data-[state=open]:bg-sidebar-accent"
                        >
                            <Avatar className="size-8 rounded-full">
                                <AvatarFallback className="rounded-full bg-[#dceecf] text-[12px] font-bold text-forest">
                                    {getInitials(auth.user.name)}
                                </AvatarFallback>
                            </Avatar>
                            <div className="grid flex-1 text-left leading-tight">
                                <span className="truncate text-[13px] font-semibold text-white">
                                    {auth.user.name}
                                </span>
                                <span className="truncate text-[10px] text-sidebar-foreground/65">
                                    {roleName}
                                </span>
                            </div>
                            <ChevronsUpDown className="ml-auto size-4" />
                        </SidebarMenuButton>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        className="w-(--radix-dropdown-menu-trigger-width) min-w-56 rounded-[12px]"
                        align="end"
                        side={isMobile ? 'top' : state === 'collapsed' ? 'right' : 'top'}
                    >
                        <DropdownMenuLabel className="font-normal">
                            <p className="truncate text-sm font-semibold">
                                {auth.user.name}
                            </p>
                            <p className="truncate text-xs text-muted-foreground">
                                {auth.user.email}
                            </p>
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem asChild>
                            <Link
                                href={settings.profile()}
                                className="w-full"
                                onClick={onNavigate}
                            >
                                <Settings />
                                Account settings
                            </Link>
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem asChild>
                            <Link
                                href={logout()}
                                as="button"
                                className="w-full text-destructive"
                                onClick={cleanup}
                            >
                                <LogOut />
                                Sign out
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        </SidebarMenu>
    );
}
