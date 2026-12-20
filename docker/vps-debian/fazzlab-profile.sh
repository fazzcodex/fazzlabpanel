# Prompt dan identitas VPS FazzLab.
# File ini sengaja hanya mengubah prompt dan PATH; konfigurasi sistem lain
# tidak disentuh.

FAZZLAB_ID="${P_SERVER_UUID:-$(hostname 2>/dev/null)}"
FAZZLAB_ID="${FAZZLAB_ID%%-*}"
[ -n "$FAZZLAB_ID" ] || FAZZLAB_ID="server"
FAZZLAB_ID="${FAZZLAB_ID:0:8}"

export FAZZLAB_HOST="fazzlab-${FAZZLAB_ID}"
export PS1='\[\e[38;5;208m\]\u@'"${FAZZLAB_HOST}"'\[\e[0m\]:\[\e[1;34m\]\w\[\e[0m\]\$ '

# Runtime yang dipasang di /usr/local tidak selalu ada di PATH shell lama.
case ":$PATH:" in
    *:/usr/local/go/bin:*) ;;
    *) export PATH="/usr/local/go/bin:$PATH" ;;
esac
case ":$PATH:" in
    *:/usr/local/cargo/bin:*) ;;
    *) export PATH="/usr/local/cargo/bin:$PATH" ;;
esac
case ":$PATH:" in
    *:/usr/local/dotnet:*) ;;
    *) export PATH="/usr/local/dotnet:$PATH" ;;
esac

# Login shell Debian membuang direktori sbin dari PATH. Tambahkan kembali agar
# nginx, sshd, dan tool sistem lain bisa dipanggil tanpa path absolut.
for _fazz_dir in /usr/local/sbin /usr/sbin /sbin "$HOME/.local/bin"; do
    case ":$PATH:" in
        *":${_fazz_dir}:"*) ;;
        *) export PATH="${_fazz_dir}:$PATH" ;;
    esac
done
unset _fazz_dir

export RUSTUP_HOME="${RUSTUP_HOME:-/usr/local/rustup}"
export CARGO_HOME="${CARGO_HOME:-/usr/local/cargo}"
export DOTNET_ROOT="${DOTNET_ROOT:-/usr/local/dotnet}"
export JAVA_HOME="${JAVA_HOME:-/usr/lib/jvm/default-java}"

alias ll='ls -alF'
alias la='ls -A'
alias l='ls -CF'
