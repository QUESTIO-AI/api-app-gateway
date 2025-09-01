FROM --platform=linux/arm64/v8 docker.io/rockylinux/rockylinux:9.6

 # Install EPEL and Remi's repository
RUN dnf install -y epel-release
RUN dnf config-manager --set-enabled crb
RUN dnf module reset php -y && dnf install -y https://rpms.remirepo.net/enterprise/remi-release-9.rpm
RUN dnf update -y
RUN dnf clean all

# system utilities
RUN dnf install procps-ng

# Enable the desired PHP module (e.g., PHP 8.3)
# Adjust 'php:remi-8.4' if you need a different version
RUN dnf module enable -y php:remi-8.4
RUN dnf update -y
RUN dnf clean all

# Install deps
RUN dnf install -y sudo
RUN dnf -y groupinstall 'Development Tools'
RUN dnf install -y curl
RUN dnf install -y vim
RUN dnf install -y git
RUN dnf install -y telnet
RUN dnf install -y pcre
RUN dnf install -y zlib
RUN dnf install -y openssl
RUN dnf install -y php-devel

RUN dnf install -y php
RUN dnf install -y php-cli
RUN dnf install -y php-fpm
RUN dnf install -y php-bcmath
RUN dnf install -y php-imap
RUN dnf install -y php-intl
RUN dnf install -y php-ldap
RUN dnf install -y php-lz4
RUN dnf install -y php-mbstring
RUN dnf install -y php-pdo
RUN dnf install -y php-snappy
RUN dnf install -y php-soap
RUN dnf install -y php-xml
RUN dnf install -y php-gmp
# RUN  dnf install -y php-enchant
RUN dnf install -y php-gd
RUN dnf install -y php-mysqlnd
RUN dnf install -y php-pgsql
RUN dnf install -y php-pecl-mongodb
RUN dnf install -y php-opcache
RUN dnf install -y php-pecl-oauth
RUN dnf install -y php-pecl-uuid
RUN dnf install -y php-pecl-zip
RUN dnf install -y php-pecl-ssh2
RUN dnf install -y php-pecl-ssdeep
RUN dnf install -y php-pecl-stomp
RUN dnf install -y php-pecl-mailparse
RUN dnf install -y php-pecl-xpass
RUN dnf install -y php-pecl-yaml
RUN dnf install -y php-pecl-xmlrpc
RUN dnf install -y php-pecl-imagick-im7
#RUN dnf install -y php-pecl-libsodium
RUN dnf install -y php-pecl-mcrypt
RUN dnf install -y php-pecl-geoip
RUN dnf install -y php-pecl-ip2location
RUN dnf install -y php-pecl-geospatial
RUN dnf install -y php-pecl-solr2
# RUN dnf install -y php-pecl-sphinx # na remi 8.4
RUN dnf install -y php-pecl-redis
RUN dnf install -y php-pecl-memcached
RUN dnf install -y php-pecl-varnish
RUN dnf install -y php-pecl-opentelemetry
RUN dnf install -y php-pecl-xdebug
# RUN dnf install -y php-dbg
# RUN dnf install -y php-pecl-vld
# RUN dnf install -y php-pecl-trace
# RUN dnf install -y php-pecl-timecop
# RUN dnf install -y php-ioncube-loader
# RUN dnf install -y install php-suhosin
RUN dnf install -y mod_ssl
RUN dnf install -y openssl
RUN dnf install -y mod_security
RUN dnf clean all

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/local/bin/composer

RUN dnf install -y httpd
RUN dnf install -y nodejs
RUN dnf clean all

# Create a non-root user (recommended for security)
RUN useradd -ms /bin/bash vscode \
    && echo "vscode ALL=(ALL) NOPASSWD:ALL" >> /etc/sudoers

# Set the working directory
WORKDIR /workspaces/${localWorkspaceFolderBasename}

# Switch to the non-root user
USER vscode