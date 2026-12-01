FROM postgres:18-alpine

COPY backup.sh restore.sh /usr/local/bin/
RUN sed -i 's/\r$//' /usr/local/bin/backup.sh /usr/local/bin/restore.sh \
    && chmod +x /usr/local/bin/backup.sh /usr/local/bin/restore.sh \
    && mkdir -p /backups \
    && chown postgres:postgres /backups

USER postgres

CMD ["backup.sh"]
